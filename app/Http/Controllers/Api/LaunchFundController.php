<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FundContribution;
use App\Models\LaunchFund;
use Illuminate\Http\Request;

class LaunchFundController extends Controller
{
    public function show(Request $request)
    {
        $this->adminOnly($request);

        return response()->json($this->payload());
    }

    public function update(Request $request)
    {
        $this->adminOnly($request);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'target_amount' => 'required|numeric|min:1|max:9999999999',
            'set_aside_percent' => 'required|integer|min:0|max:100',
        ], [
            'name.required' => 'Enter a name for the launch.',
            'name.max' => 'The name must be 100 characters or fewer.',
            'target_amount.required' => 'Enter the target amount.',
            'target_amount.numeric' => 'Target must be a number, for example 500000.',
            'target_amount.min' => 'Target must be more than zero.',
            'set_aside_percent.required' => 'Enter the percentage to set aside.',
            'set_aside_percent.integer' => 'Percentage must be a whole number, for example 10.',
            'set_aside_percent.min' => 'Percentage cannot be below 0.',
            'set_aside_percent.max' => 'Percentage cannot be above 100.',
        ]);

        $fund = LaunchFund::first();
        $fund ? $fund->update($data) : LaunchFund::create($data);

        return response()->json($this->payload());
    }

    public function saveContribution(Request $request)
    {
        $this->adminOnly($request);

        $data = $request->validate([
            'month' => 'required|date_format:Y-m',
            'amount' => 'required|numeric|min:0.01|max:9999999999',
        ], [
            'month.required' => 'Choose the month.',
            'month.date_format' => 'Enter the month like 2026-11.',
            'amount.required' => 'Enter the amount set aside.',
            'amount.numeric' => 'Amount must be a number, for example 20000.',
            'amount.min' => 'Amount must be more than zero.',
        ]);

        FundContribution::updateOrCreate(
            ['month' => $data['month']],
            ['amount' => $data['amount'], 'user_id' => $request->user()->id]
        );

        return response()->json($this->payload());
    }

    public function deleteContribution(Request $request, string $month)
    {
        $this->adminOnly($request);

        FundContribution::where('month', $month)->delete();

        return response()->json($this->payload());
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only the owner can use the launch fund.');
    }

    private function payload(): array
    {
        $fund = LaunchFund::first();
        $contributions = FundContribution::orderByDesc('month')->get(['month', 'amount']);

        $saved = round((float) $contributions->sum('amount'), 2);
        $target = $fund ? (float) $fund->target_amount : 0;

        return [
            'launch' => $fund ? [
                'name' => $fund->name,
                'target_amount' => $target,
                'set_aside_percent' => (int) $fund->set_aside_percent,
            ] : null,
            'saved_total' => $saved,
            'remaining' => $fund ? max(round($target - $saved, 2), 0) : null,
            'progress_percent' => $fund && $target > 0 ? min(round($saved / $target * 100, 1), 100) : 0,
            'contributions' => $contributions,
        ];
    }
}