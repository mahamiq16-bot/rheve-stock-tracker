<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProductImportController extends Controller
{
    private const REQUIRED = ['sku', 'name', 'category'];
    private const KNOWN = ['sku', 'name', 'category', 'colour', 'size', 'unit_price', 'quantity', 'reorder_level'];
    private const SKU_REGEX = '/^RHV-(MP|WP|MK|WK)-\d{2}-[A-Z]{3}-(\d{2}|S|M|L|XL)$/';

    // Must match the value your stock-in code stores in stock_movements.type
    private const OPENING_TYPE = 'in';

    public function preview(Request $request): JsonResponse
    {
        $parsed = $this->parse($request);

        return response()->json([
            'total' => $parsed['total'],
            'valid' => count($parsed['rows']),
            'errors' => $parsed['errors'],
            'can_import' => $parsed['total'] > 0 && count($parsed['errors']) === 0,
            'sample' => array_slice($parsed['rows'], 0, 10),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $parsed = $this->parse($request);

        if ($parsed['total'] === 0) {
            throw ValidationException::withMessages(['file' => ['The file has no product rows.']]);
        }

        if (count($parsed['errors']) > 0) {
            return response()->json([
                'message' => 'Nothing was imported. Fix the rows below and try again.',
                'errors' => $parsed['errors'],
            ], 422);
        }

        $userId = $request->user()->id;

        DB::transaction(function () use ($parsed, $userId) {
            $categoryIds = [];

            foreach ($parsed['rows'] as $row) {
                $categoryIds[$row['category']] ??= Category::firstOrCreate(['name' => $row['category']])->id;

                $product = Product::create([
                    'sku' => $row['sku'],
                    'name' => $row['name'],
                    'category_id' => $categoryIds[$row['category']],
                    'colour' => $row['colour'],
                    'size' => $row['size'],
                    'unit_price' => $row['unit_price'] ?? 0,
                    'quantity' => $row['quantity'] ?? 0,
                    'reorder_level' => $row['reorder_level'] ?? 0,
                ]);

                if ($product->quantity > 0) {
                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $userId,
                        'type' => self::OPENING_TYPE,
                        'quantity' => $product->quantity,
                        'reason' => 'Opening stock (CSV import)',
                        'occurred_at' => now(),
                    ]);
                }
            }
        });

        return response()->json([
            'message' => count($parsed['rows']) . ' products imported.',
            'imported' => count($parsed['rows']),
        ], 201);
    }

    private function parse(Request $request): array
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Choose a CSV file first.',
            'file.mimes' => 'The file must be a .csv file.',
            'file.max' => 'The file must be 2 MB or smaller.',
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (! $header) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => ['The file is empty.']]);
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $missing = array_values(array_diff(self::REQUIRED, $header));
        if ($missing) {
            fclose($handle);
            throw ValidationException::withMessages([
                'file' => ['Missing column(s): ' . implode(', ', $missing) . '.'],
            ]);
        }

        $rows = [];
        $errors = [];
        $total = 0;
        $line = 1;
        $seen = [];

        while (($cells = fgetcsv($handle)) !== false) {
            $line++;
            if (count($cells) === 1 && trim((string) $cells[0]) === '') {
                continue; // blank line
            }
            $total++;

            $row = [];
            foreach (self::KNOWN as $col) {
                $i = array_search($col, $header, true);
                $value = $i === false ? null : trim((string) ($cells[$i] ?? ''));
                $row[$col] = $value === '' ? null : $value;
            }

            $validator = Validator::make($row, [
                'sku' => ['required', 'string', 'max:50', 'regex:' . self::SKU_REGEX],
                'name' => ['required', 'string', 'max:255'],
                'category' => ['required', 'string', 'max:100'],
                'colour' => ['nullable', 'string', 'max:50'],
                'size' => ['nullable', 'string', 'max:20'],
                'unit_price' => ['nullable', 'numeric', 'min:0'],
                'quantity' => ['nullable', 'integer', 'min:0'],
                'reorder_level' => ['nullable', 'integer', 'min:0'],
            ], [
                'sku.regex' => 'SKU format is not valid (example: RHV-WK-01-BLK-S).',
            ]);

            if ($validator->fails()) {
                $errors[] = ['row' => $line, 'sku' => $row['sku'], 'message' => $validator->errors()->first()];
                continue;
            }

            if (isset($seen[$row['sku']])) {
                $errors[] = ['row' => $line, 'sku' => $row['sku'], 'message' => 'Duplicate SKU in this file (also on row ' . $seen[$row['sku']] . ').'];
                continue;
            }
            $seen[$row['sku']] = $line;

            $rows[] = $row;
        }
        fclose($handle);

        // Reject SKUs that already exist in the database
        $existing = Product::whereIn('sku', array_column($rows, 'sku'))->pluck('sku')->all();
        if ($existing) {
            $existing = array_flip($existing);
            $ok = [];
            foreach ($rows as $row) {
                if (isset($existing[$row['sku']])) {
                    $errors[] = ['row' => $seen[$row['sku']], 'sku' => $row['sku'], 'message' => 'This SKU already exists.'];
                } else {
                    $ok[] = $row;
                }
            }
            $rows = $ok;
        }

        usort($errors, fn ($a, $b) => $a['row'] <=> $b['row']);

        return ['total' => $total, 'rows' => $rows, 'errors' => $errors];
    }
}