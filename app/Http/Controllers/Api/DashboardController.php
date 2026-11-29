<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FundContribution;
use App\Models\LaunchFund;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ProfitLossCalculator;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProfitLossCalculator $calculator)
    {
        $needsRestocking = Product::whereColumn('quantity', '<=', 'reorder_level')
            ->orderBy('quantity')
            ->orderBy('sku')
            ->limit(8)
            ->get(['id', 'sku', 'name', 'quantity', 'reorder_level']);

        $recent = StockMovement::with(['product:id,sku,name', 'user:id,name'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return response()->json([
            'stock' => [
                'products' => Product::count(),
                'units_in_stock' => (int) Product::sum('quantity'),
                // value at the selling price, so staff can see it without seeing any cost
                'stock_value' => round((float) Product::selectRaw('COALESCE(SUM(quantity * unit_price), 0) as total_value')->value('total_value'), 2),
                'low_stock_count' => Product::where('quantity', '>', 0)->whereColumn('quantity', '<=', 'reorder_level')->count(),
                'out_of_stock_count' => Product::where('quantity', '<=', 0)->count(),
            ],
            'low_stock' => $needsRestocking,
            'recent_movements' => $recent,
            'finance' => $request->user()->isAdmin() ? $this->finance($calculator) : null,
        ]);
    }

    private function finance(ProfitLossCalculator $calculator): array
    {
        $month = now()->format('Y-m');
        $pl = $calculator->forMonth($month);

        $fund = LaunchFund::first();
        $saved = round((float) FundContribution::sum('amount'), 2);
        $target = $fund ? (float) $fund->target_amount : 0;

        return [
            'month' => $month,
            'sales' => $pl['revenue'],
            'expenses' => $pl['expenses_total'],
            'net_profit' => $pl['net_profit'],
            'launch' => $fund ? [
                'name' => $fund->name,
                'target_amount' => $target,
                'saved_total' => $saved,
                'progress_percent' => $target > 0 ? min(round($saved / $target * 100, 1), 100) : 0,
            ] : null,
        ];
    }
}