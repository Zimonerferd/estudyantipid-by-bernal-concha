<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Income;
use App\Models\SavingsDeposit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * One list of every money movement for a student: money added, expenses, and savings deposits.
 * Each entry carries the balance right after it, so the numbers always add up to the Current balance.
 */
class TransactionLog
{
    /** Oldest first, each row with the running balance after it. */
    public static function forUser(User $user): Collection
    {
        $rows = collect();

        foreach (Income::where('user_id', $user->id)->get() as $income) {
            $rows->push(self::row('income', $income->id, $income->received_on, $income->source, null,
                (float) $income->amount, $income->created_at, 1));
        }

        foreach (Expense::where('user_id', $user->id)->get() as $expense) {
            $rows->push(self::row('expense', $expense->id, $expense->spent_on, $expense->title, $expense->category,
                -(float) $expense->amount, $expense->created_at, 2));
        }

        foreach (SavingsDeposit::with('goal')->where('user_id', $user->id)->get() as $deposit) {
            $rows->push(self::row('savings', $deposit->id, $deposit->deposited_on,
                'Added to ' . ($deposit->goal?->name ?? 'a savings goal'), 'Savings',
                -(float) $deposit->amount, $deposit->created_at, 3));
        }

        $balance = 0.0;

        // Same day: money in first, then spending, then savings, so the balance never dips for no reason.
        return $rows
            ->sortBy(fn ($r) => [$r['date']->toDateString(), $r['order'], $r['created'], $r['id']])
            ->values()
            ->map(function ($r) use (&$balance) {
                $balance = round($balance + $r['signed'], 2);
                $r['balance'] = $balance;

                return $r;
            });
    }

    /**
     * Keep only the rows that match the filters.
     * $filters: type (income|expense|savings|null), category, from (Carbon|null), to (Carbon|null), q (string)
     */
    public static function filter(Collection $rows, array $filters): Collection
    {
        return $rows->filter(function ($r) use ($filters) {
            if ($filters['type'] && $r['kind'] !== $filters['type']) {
                return false;
            }

            if ($filters['category'] && $r['category'] !== $filters['category']) {
                return false;
            }

            if ($filters['from'] && $r['date']->lt($filters['from'])) {
                return false;
            }

            if ($filters['to'] && $r['date']->gt($filters['to'])) {
                return false;
            }

            if ($filters['q'] !== '') {
                $haystack = mb_strtolower($r['title'] . ' ' . ($r['category'] ?? ''));

                if (! str_contains($haystack, mb_strtolower($filters['q']))) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    private static function row(string $kind, int $id, Carbon $date, string $title, ?string $category,
                                float $signed, ?Carbon $created, int $order): array
    {
        return [
            'kind'     => $kind,
            'id'       => $id,
            'date'     => $date,
            'title'    => $title,
            'category' => $category,
            'signed'   => $signed,
            'amount'   => abs($signed),
            'created'  => $created?->timestamp ?? 0,
            'order'    => $order,
        ];
    }
}
