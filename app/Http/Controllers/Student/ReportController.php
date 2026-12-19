<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\PeriodReport;
use App\Services\TransactionLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $all = TransactionLog::forUser($user);

        [$period, $date] = $this->resolve($request, $all, $user->created_at);
        $report = new PeriodReport($period, $date, $all);

        $first = $this->firstDate($all, $user->created_at);
        $today = now()->startOfDay();

        // Previous / next period buttons (greyed out when there's nothing there)
        [$prevStart, $prevEnd] = PeriodReport::bounds($period, PeriodReport::shift($period, $date, -1));
        [$nextStart]           = PeriodReport::bounds($period, PeriodReport::shift($period, $date, 1));

        $previous = $report->previousTotal();
        $total = $report->total();

        return view('student.reports', [
            'report'   => $report,
            'period'   => $period,
            'dateKey'  => $date->toDateString(),
            'prevDate' => $prevEnd->gte($first) ? $prevStart->toDateString() : null,
            'nextDate' => $nextStart->lte($today) ? $nextStart->toDateString() : null,

            'categories' => $report->byCategory(),
            'chart'      => $report->chart(),

            // The "pick a day" calendar is only shown on the Daily tab
            'calendar'   => $period === 'daily'
                ? $this->calendar($all, $date, $request->string('cal')->toString(), $first, $today)
                : null,

            'vs' => [
                'has_data' => $previous > 0,
                'percent'  => $previous > 0 ? (int) round(($total - $previous) / $previous * 100) : 0,
                'diff'     => abs($total - $previous),
                'less'     => $total < $previous,
            ],
        ]);
    }

    /**
     * A month grid (Monday first) where every day is tappable.
     * A dot marks days that have transactions. ?cal=2026-11 switches the month being shown.
     */
    private function calendar(Collection $all, Carbon $selected, string $calKey, Carbon $first, Carbon $today): array
    {
        $month = $this->parseMonth($calKey) ?? $selected->copy()->startOfMonth();

        $minMonth = $first->copy()->startOfMonth();
        $maxMonth = $today->copy()->startOfMonth();

        if ($month->gt($maxMonth)) {
            $month = $maxMonth;
        }
        if ($month->lt($minMonth)) {
            $month = $minMonth;
        }

        $perDay = $all->groupBy(fn ($r) => $r['date']->toDateString())->map->count();

        $cells = array_fill(0, $month->dayOfWeekIso - 1, null); // blanks before the 1st

        for ($day = 1; $day <= $month->daysInMonth; $day++) {
            $date = $month->copy()->day($day)->startOfDay();
            $key = $date->toDateString();

            $cells[] = [
                'day'      => $day,
                'date'     => $key,
                'count'    => (int) $perDay->get($key, 0),
                'selected' => $date->isSameDay($selected),
                'today'    => $date->isSameDay($today),
                'disabled' => $date->gt($today) || $date->lt($first),
            ];
        }

        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        return [
            'key'   => $month->format('Y-m'),
            'label' => $month->format('F Y'),
            'cells' => $cells,
            'prev'  => $month->copy()->subMonthNoOverflow()->endOfMonth()->gte($first)
                ? $month->copy()->subMonthNoOverflow()->format('Y-m') : null,
            'next'  => $month->copy()->addMonthNoOverflow()->startOfMonth()->lte($today)
                ? $month->copy()->addMonthNoOverflow()->format('Y-m') : null,
        ];
    }

    private function parseMonth(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m', $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Download the period's transactions as a CSV (opens in Excel / Google Sheets). */
    public function export(Request $request)
    {
        $user = $request->user();
        $all = TransactionLog::forUser($user);

        [$period, $date] = $this->resolve($request, $all, $user->created_at);
        $report = new PeriodReport($period, $date, $all);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads the file as UTF-8

            fputcsv($out, ['Date', 'Type', 'Description', 'Category', 'Amount (PHP)', 'Balance after (PHP)'], ',', '"', '');

            foreach ($report->ascending() as $r) {
                fputcsv($out, [
                    $r['date']->toDateString(),
                    ['income' => 'Money in', 'expense' => 'Expense', 'savings' => 'Savings'][$r['kind']],
                    $this->safe($r['title']),
                    $this->safe($r['category'] ?? ''),
                    number_format($r['signed'], 2, '.', ''),
                    number_format($r['balance'], 2, '.', ''),
                ], ',', '"', '');
            }

            fclose($out);
        }, 'estudyantipid-report-' . $period . '-' . $report->start->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * ?period=daily|weekly|monthly and ?date=2026-11-28 (any day inside the period).
     * The date is kept between the student's first record and today.
     */
    private function resolve(Request $request, Collection $all, $createdAt): array
    {
        $period = $request->string('period')->toString();
        $raw = $request->string('date')->toString();

        // Older links used ?month=2026-10 for the monthly report
        $legacy = $request->string('month')->toString();
        if ($raw === '' && preg_match('/^\d{4}-\d{2}$/', $legacy)) {
            $raw = $legacy . '-01';
            $period = 'monthly';
        }

        if (! in_array($period, PeriodReport::PERIODS, true)) {
            $period = 'daily';
        }

        $today = now()->startOfDay();
        $first = $this->firstDate($all, $createdAt);

        $date = $this->parseDate($raw) ?? $today;

        if ($date->gt($today)) {
            $date = $today;
        }
        if ($date->lt($first)) {
            $date = $first->copy();
        }

        return [$period, $date];
    }

    /** The earliest day the student has anything: their sign-up day or their oldest transaction. */
    private function firstDate(Collection $all, $createdAt): Carbon
    {
        $first = Carbon::parse($createdAt)->startOfDay();

        $oldest = $all->first()['date'] ?? null;

        return $oldest && $oldest->lt($first) ? $oldest->copy()->startOfDay() : $first;
    }

    private function parseDate(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Stops a title like "=SUM(...)" from running as a formula when the CSV is opened in Excel. */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
