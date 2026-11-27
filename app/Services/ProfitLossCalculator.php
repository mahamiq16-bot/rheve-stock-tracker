<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\FundContribution;
use App\Models\LaunchFund;
use App\Models\StockMovement;
use Carbon\Carbon;

class ProfitLossCalculator
{
    /**
     * @param string $month in the form 2026-11
     */
    public function forMonth(string $month): array
    {
        $start = Carbon::parse($month . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $sales = StockMovement::where('type', 'out')
            ->where('reason', 'Sale')
            ->whereNotNull('sale_price')
            ->whereBetween('occurred_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(quantity * sale_price), 0) as revenue')
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(cost_price, 0)), 0) as cost')
            ->selectRaw('COALESCE(SUM(quantity), 0) as units')
            ->selectRaw('COUNT(*) as line_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN cost_price IS NULL THEN 1 ELSE 0 END), 0) as missing_cost')
            ->first();

        $unpriced = StockMovement::where('type', 'out')
            ->where('reason', 'Sale')
            ->whereNull('sale_price')
            ->whereBetween('occurred_at', [$start, $end])
            ->count();

        $expenses = Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])->get();
        $expensesTotal = round((float) $expenses->sum('amount'), 2);
        $byCategory = $expenses->groupBy('category')
            ->map(fn ($group) => round((float) $group->sum('amount'), 2));

        $revenue = round((float) $sales->revenue, 2);
        $cost = round((float) $sales->cost, 2);
        $gross = round($revenue - $cost, 2);
        $net = round($gross - $expensesTotal, 2);

        // Launch fund: a suggested set-aside (a percentage of a profit) and the amount actually recorded.
        $fund = LaunchFund::first();
        $percent = $fund ? (int) $fund->set_aside_percent : 0;
        $suggested = $net > 0 ? round($net * $percent / 100, 2) : 0.0;
        $recorded = round((float) (FundContribution::where('month', $month)->value('amount') ?? 0), 2);

        return [
            'month' => $month,
            'revenue' => $revenue,
            'cost_of_goods' => $cost,
            'gross_profit' => $gross,
            'gross_margin_percent' => $revenue > 0 ? round($gross / $revenue * 100, 1) : null,
            'expenses_total' => $expensesTotal,
            'expenses_by_category' => $byCategory,
            'net_profit' => $net,
            'launch_set' => $fund !== null,
            'set_aside_percent' => $percent,
            'set_aside_suggested' => $suggested,
            'set_aside_recorded' => $recorded,
            'net_after_set_aside' => round($net - $recorded, 2),
            'units_sold' => (int) $sales->units,
            'sales_lines' => (int) $sales->line_count,
            'missing_cost_lines' => (int) $sales->missing_cost,
            'unpriced_sale_lines' => $unpriced,
        ];
    }
}