<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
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
    private const REQUIRED_COLUMNS = ['sku', 'name', 'category'];

    private const KNOWN_COLUMNS = [
        'sku', 'name', 'category', 'colour', 'size',
        'unit_price', 'quantity', 'reorder_level',
    ];

    public function preview(Request $request): JsonResponse
    {
        $result = $this->parse($request);

        return response()->json([
            'total'      => $result['total'],
            'valid'      => count($result['rows']),
            'errors'     => $result['errors'],
            'can_import' => $result['total'] > 0 && count($result['errors']) === 0,
            'sample'     => array_slice($result['rows'], 0, 10),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $result = $this->parse($request);

        if ($result['total'] === 0) {
            return response()->json(['message' => 'The file has no product rows.'], 422);
        }

        if (count($result['errors']) > 0) {
            return response()->json([
                'message' => 'Fix the errors in the file, then upload it again. Nothing was imported.',
                'errors'  => $result['errors'],
            ], 422);
        }

        $created = DB::transaction(function () use ($result, $request) {
            $categoryIds = [];

            foreach ($result['rows'] as $row) {
                $categoryIds[$row['category']] ??= Category::firstOrCreate(['name' => $row['category']])->id;

                $product = Product::create([
                    'sku'           => $row['sku'],
                    'name'          => $row['name'],
                    'category_id'   => $categoryIds[$row['category']],
                    'colour'        => $row['colour'] ?? null,
                    'size'          => $row['size'] ?? null,
                    'unit_price'    => $row['unit_price'] ?? 0,
                    'quantity'      => $row['quantity'] ?? 0,
                    'reorder_level' => $row['reorder_level'] ?? 0,
                ]);

                if ($product->quantity > 0) {
                    StockMovement::create([
                        'product_id'  => $product->id,
                        'user_id'     => $request->user()->id,
                        'type'        => 'in',
                        'quantity'    => $product->quantity,
                        'reason'      => 'Opening stock',
                        'occurred_at' => now(),
                    ]);
                }
            }

            return count($result['rows']);
        });

        return response()->json(['created' => $created], 201);
    }

    private function parse(Request $request): array
    {
        $request->validate(
            ['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']],
            [
                'file.required' => 'Choose a CSV file to upload.',
                'file.mimes'    => 'The file must be a CSV (.csv).',
                'file.max'      => 'The file must be 2 MB or smaller.',
            ]
        );

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if ($header === false) {
            throw ValidationException::withMessages(['file' => 'The file is empty.']);
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $missing = array_diff(self::REQUIRED_COLUMNS, $header);
        if ($missing) {
            throw ValidationException::withMessages([
                'file' => 'The file must have these columns: sku, name, category. Missing: ' . implode(', ', $missing) . '.',
            ]);
        }

        $rules = [
            'sku'           => ['required', 'string', 'max:50', 'regex:/^RHV-(MP|WP|MK|WK)-\d{2}-[A-Z]{3}-(\d{2}|S|M|L|XL)$/'],
            'name'          => ['required', 'string', 'max:255'],
            'category'      => ['required', 'string', 'max:100'],
            'colour'        => ['nullable', 'string', 'max:50'],
            'size'          => ['nullable', 'string', 'max:50'],
            'unit_price'    => ['nullable', 'numeric', 'min:0'],
            'quantity'      => ['nullable', 'integer', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
        ];

        $messages = (new ProductRequest())->messages() + [
            'category.required' => "Enter the category, for example Women's Pants.",
        ];

        $existing = array_flip(Product::pluck('sku')->all());
        $seen = [];
        $rows = [];
        $errors = [];
        $total = 0;
        $line = 1;

        while (($cells = fgetcsv($handle)) !== false) {
            $line++;

            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            $total++;
            $data = [];
            foreach ($header as $i => $column) {
                if (! in_array($column, self::KNOWN_COLUMNS, true)) {
                    continue;
                }
                $value = isset($cells[$i]) ? trim($cells[$i]) : '';
                $data[$column] = $value === '' ? null : $value;
            }

            $validator = Validator::make($data, $rules, $messages);
            $problems = $validator->fails() ? $validator->errors()->all() : [];

            $sku = $data['sku'] ?? null;
            if ($sku !== null) {
                if (isset($existing[$sku])) {
                    $problems[] = $messages['sku.unique'];
                }
                if (isset($seen[$sku])) {
                    $problems[] = 'This SKU appears more than once in the file.';
                }
                $seen[$sku] = true;
            }

            if ($problems) {
                $errors[] = ['line' => $line, 'sku' => $sku, 'messages' => $problems];
            } else {
                $rows[] = $data;
            }
        }

        fclose($handle);

        return ['total' => $total, 'rows' => $rows, 'errors' => $errors];
    }
}