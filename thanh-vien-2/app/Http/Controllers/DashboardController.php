<?php

namespace App\Http\Controllers;

use App\Services\StatisticsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private StatisticsService $stats) {}

    public function index(Request $request)
    {
        $userId = auth()->id();
        [$from, $to] = $this->stats->resolveRange($request->input('period'), $request->input('from'), $request->input('to'));

        return view('dashboard.index', [
            'period'  => $request->input('period', 'month'),
            'from'    => $from,
            'to'      => $to,
            'summary' => $this->stats->summary($userId, $from, $to),
            'compare' => $this->stats->compareWithPreviousMonth($userId),
            'budgets' => $this->stats->budgetProgress($userId, now()->month, now()->year),
        ]);
    }

    /** Endpoint JSON cho Chart.js; nhận cùng bộ lọc với dashboard. */
    public function chartData(Request $request)
    {
        $userId = auth()->id();
        [$from, $to] = $this->stats->resolveRange($request->input('period'), $request->input('from'), $request->input('to'));
        $year = (int) $request->input('year', $to->year);

        $categories = $this->stats->categoryBreakdown($userId, $from, $to);

        return response()->json([
            'pie' => [
                'labels' => $categories->pluck('name'),
                'values' => $categories->pluck('total')->map(fn ($v) => (float) $v),
                'colors' => $categories->pluck('color')->map(fn ($c) => $c ?: '#6c757d'),
            ],
            'bar'  => ['year' => $year] + $this->stats->monthlySeries($userId, $year),
            'line' => $this->stats->dailyExpense($userId, $from, $to),
        ]);
    }
}
