<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * A daily, weekly or monthly report, worked out from the student's transaction log
 * (see TransactionLog), so the totals always match the Transactions page.
 */
class PeriodReport
{
    public const PERIODS = ['daily', 'weekly', 'monthly'];

    public Carbon $start;
    public Carbon $end;

    /** The transactions inside this period, oldest first. */
    private Collection $rows;

    /**
     * @param Collection $all every transaction for the student (TransactionLog::forUser)
     * @param Carbon     $date any date inside the period you want
     */
    public function __construct(private string $period, Carbon $date, private Collection $all)
    {
        [$this->start, $this->end] = self::bounds($period, $date);
        $this->rows = $this->within($this->start, $this->end);
    }

    /** First and last day (both at midnight) of the period that contains $date. */
    public static function bounds(string $period, Carbon $date): array
    {
        return match ($period) {
            'weekly'  => [$date->copy()->startOfWeek()->startOfDay(), $date->copy()->endOfWeek()->startOfDay()],
            'monthly' => [$date->copy()->startOfMonth()->startOfDay(), $date->copy()->endOfMonth()->startOfDay()],
            default   => [$date->copy()->startOfDay(), $date->copy()->startOfDay()],
        };
    }

    /** Move $date forward ($n = 1) or back ($n = -1) by one day, week or month. */
    public static function shift(string $period, Carbon $date, int $n): Carbon
    {
        return match ($period) {
            'weekly'  => $date->copy()->addWeeks($n),
            'monthly' => $date->copy()->startOfMonth()->addMonthsNoOverflow($n),
            default   => $date->copy()->addDays($n),
        };
    }

    public function title(): string
    {
        return match ($this->period) {
            'weekly'  => $this->start->format('M j') . ' – ' . $this->end->format('M j, Y'),
            'monthly' => $this->start->format('F Y'),
            default   => $this->start->format('l, F j, Y'),
        };
    }

    /** "yesterday", "last week" or "last month", for the comparison card. */
    public function compareLabel(): string
    {
        return match ($this->period) {
            'weekly'  => 'last week',
            'monthly' => 'last month',
            default   => 'the day before',
        };
    }

    // ---------- totals ----------

    /** Total spent (expenses only). */
    public function total(): float
    {
        return $this->sum($this->rows, 'expense');
    }

    public function income(): float
    {
        return $this->sum($this->rows, 'income');
    }

    public function saved(): float
    {
        return $this->sum($this->rows, 'savings');
    }

    public function expenseCount(): int
    {
        return $this->rows->where('kind', 'expense')->count();
    }

    /** Days the average is spread over: up to today if the period is still running. */
    public function daysCounted(): int
    {
        $last = $this->end->gt(now()->startOfDay()) ? now()->startOfDay() : $this->end;

        return (int) abs($this->start->diffInDays($last)) + 1;
    }

    public function dailyAverage(): float
    {
        return $this->total() / max(1, $this->daysCounted());
    }

    /** What was spent in the period just before this one. */
    public function previousTotal(): float
    {
        [$from, $to] = self::bounds($this->period, self::shift($this->period, $this->start, -1));

        return $this->sum($this->within($from, $to), 'expense');
    }

    /** The balance at the end of the day before this period starts (money carried over). */
    public function openingBalance(): float
    {
        $before = $this->all->filter(fn ($r) => $r['date']->lt($this->start))->last();

        return $before ? (float) $before['balance'] : 0.0;
    }

    /** The money the student had to work with: what was carried over plus what was added in the period. */
    public function budget(): float
    {
        return $this->openingBalance() + $this->income();
    }

    /** Budget minus what was spent and set aside. */
    public function left(): float
    {
        return $this->budget() - $this->total() - $this->saved();
    }

    // ---------- lists ----------

    /** Every transaction in the period, newest first. */
    public function transactions(): Collection
    {
        return $this->rows->reverse()->values();
    }

    /** Every transaction in the period, oldest first (for the CSV). */
    public function ascending(): Collection
    {
        return $this->rows;
    }

    public function top(int $limit = 5): Collection
    {
        return $this->rows->where('kind', 'expense')->sortByDesc('amount')->take($limit)->values();
    }

    /** @return array<int, array{name: string, amount: float, percent: int}> biggest first */
    public function byCategory(): array
    {
        $total = $this->total();

        return $this->rows
            ->where('kind', 'expense')
            ->groupBy('category')
            ->map(fn ($group, $name) => [
                'name'    => (string) $name,
                'amount'  => (float) $group->sum('amount'),
                'percent' => $total > 0 ? (int) round($group->sum('amount') / $total * 100) : 0,
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    // ---------- chart ----------

    public function chartTitle(): string
    {
        return match ($this->period) {
            'weekly'  => 'Spending by day',
            'monthly' => 'Spending by week',
            default   => 'Last 7 days',
        };
    }

    /** @return array<int, array{label: string, title: string, amount: float}> */
    public function chart(): array
    {
        return match ($this->period) {
            'weekly'  => $this->daysChart($this->start, 7),
            'monthly' => $this->weeksChart(),
            default   => $this->daysChart($this->start->copy()->subDays(6), 7, 'D j'),
        };
    }

    private function daysChart(Carbon $from, int $count, string $labelFormat = 'D'): array
    {
        $expenses = $this->all->where('kind', 'expense');
        $bars = [];

        for ($i = 0; $i < $count; $i++) {
            $day = $from->copy()->addDays($i);

            $bars[] = [
                'label'  => $day->format($labelFormat),
                'title'  => $day->format('l, M j'),
                'amount' => (float) $expenses->filter(fn ($r) => $r['date']->isSameDay($day))->sum('amount'),
            ];
        }

        return $bars;
    }

    /** Blocks of 7 days: days 1-7, 8-14, 15-21, 22-28, and the rest. */
    private function weeksChart(): array
    {
        $daysInMonth = $this->start->daysInMonth;
        $weeks = (int) ceil($daysInMonth / 7);
        $amounts = array_fill(1, $weeks, 0.0);

        foreach ($this->rows->where('kind', 'expense') as $row) {
            $week = min($weeks, (int) ceil($row['date']->day / 7));
            $amounts[$week] += $row['amount'];
        }

        $bars = [];
        foreach ($amounts as $week => $amount) {
            $from = ($week - 1) * 7 + 1;
            $to = $week === $weeks ? $daysInMonth : $week * 7;

            $bars[] = ['label' => "Wk {$week}", 'title' => "Days {$from}–{$to}", 'amount' => $amount];
        }

        return $bars;
    }

    // ---------- helpers ----------

    private function within(Carbon $from, Carbon $to): Collection
    {
        return $this->all->filter(fn ($r) => $r['date']->between($from, $to))->values();
    }

    private function sum(Collection $rows, string $kind): float
    {
        return (float) $rows->where('kind', $kind)->sum('amount');
    }
}
