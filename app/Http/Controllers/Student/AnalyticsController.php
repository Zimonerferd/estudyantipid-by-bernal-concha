<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Expense;
use App\Services\WeeklySummary;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    /** Colours for the category graph (the first ones are the brand greens). */
    private const PALETTE = ['A3E635', '65A30D', '3F6212', 'C2410C', 'F59E0B', '14B8A6', '6366F1', 'EC4899', '64748B'];

    public function __invoke(Request $request)
    {
        $summary = new WeeklySummary($request->user());

        $daily = $summary->dailyTotals();
        $total = $summary->spentTotal();

        // Biggest day (null when nothing has been spent yet)
        $biggest = collect($daily)->sortByDesc('amount')->first();
        if ($biggest && $biggest['amount'] <= 0) {
            $biggest = null;
        }

        // Top category and its share of this week's spending
        $byCategory = $summary->spentByCategory()->sortDesc();
        $topCategory = null;
        if ($total > 0 && $byCategory->isNotEmpty()) {
            $topCategory = [
                'name'    => $byCategory->keys()->first(),
                'percent' => (int) round($byCategory->first() / $total * 100),
            ];
        }

        // This week compared with last week
        $last = $summary->spentLastWeek();
        $vsLastWeek = [
            'has_data' => $last > 0,
            'percent'  => $last > 0 ? (int) round(($total - $last) / $last * 100) : 0,
            'diff'     => abs($total - $last),
            'less'     => $total < $last,
        ];

        $range = $request->string('range')->toString();
        if (! in_array($range, ['week', 'month', 'all'], true)) {
            $range = 'month';
        }

        return view('student.analytics', [
            'daily'         => $daily,
            'biggest'       => $biggest,
            'topCategory'   => $topCategory,
            'vsLastWeek'    => $vsLastWeek,
            'range'         => $range,
            'categoryGraph' => $this->categoryGraph($request, $range),
        ]);
    }

    /** Every category with what was spent in it (this week, this month or all time), for the graph. */
    private function categoryGraph(Request $request, string $range): array
    {
        $query = Expense::where('user_id', $request->user()->id);

        if ($range === 'week') {
            $query->whereDate('spent_on', '>=', now()->startOfWeek()->toDateString())
                  ->whereDate('spent_on', '<=', now()->endOfWeek()->toDateString());
        } elseif ($range === 'month') {
            $query->whereDate('spent_on', '>=', now()->startOfMonth()->toDateString())
                  ->whereDate('spent_on', '<=', now()->endOfMonth()->toDateString());
        }

        $spent = $query->get()->groupBy('category')->map(fn ($g) => (float) $g->sum('amount'));

        // All the admin's categories (even ones with nothing spent), plus any older ones that were used.
        $names = Category::spending()->orderBy('id')->pluck('name')->merge($spent->keys())->unique();

        $total = (float) $spent->sum();

        $rows = $names
            ->map(fn ($name) => ['name' => $name, 'amount' => (float) $spent->get($name, 0.0)])
            ->sortByDesc('amount')
            ->values()
            ->map(fn ($row, $i) => $row + [
                'percent' => $total > 0 ? (int) round($row['amount'] / $total * 100) : 0,
                'color'   => self::PALETTE[$i % count(self::PALETTE)],
            ]);

        return ['rows' => $rows->all(), 'total' => $total];
    }
}
