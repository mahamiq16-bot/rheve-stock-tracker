<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProfitLossCalculator;
use Illuminate\Http\Request;

class ProfitLossController extends Controller
{
    public function __invoke(Request $request, ProfitLossCalculator $calculator)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only the owner can view profit and loss.');

        $request->validate(['month' => 'nullable|date_format:Y-m']);

        $month = $request->query('month', now()->format('Y-m'));

        return response()->json($calculator->forMonth($month));
    }
}