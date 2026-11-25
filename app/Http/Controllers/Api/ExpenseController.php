<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only the owner can view expenses.');

        $request->validate(['month' => 'nullable|date_format:Y-m']);

        $month = $request->query('month', now()->format('Y-m'));
        $start = Carbon::parse($month . '-01');
        $end = $start->copy()->endOfMonth();

        $expenses = Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $byCategory = $expenses->groupBy('category')
            ->map(fn ($group) => round((float) $group->sum('amount'), 2));

        return response()->json([
            'month' => $month,
            'expenses' => $expenses,
            'totals' => [
                'overall' => round((float) $expenses->sum('amount'), 2),
                'by_category' => $byCategory,
            ],
        ]);
    }

    public function store(ExpenseRequest $request)
    {
        $expense = Expense::create($request->validated() + ['user_id' => $request->user()->id]);

        return response()->json($expense, 201);
    }

    public function update(ExpenseRequest $request, Expense $expense)
    {
        $expense->update($request->validated());

        return response()->json($expense);
    }

    public function destroy(Request $request, Expense $expense)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only the owner can delete expenses.');

        $expense->delete();

        return response()->json(['message' => 'Expense deleted.']);
    }
}