<?php

namespace App\Services;

use App\Models\BudgetLimit;
use App\Models\Category;
use App\Models\Expense;
use App\Models\SavingsDeposit;
use App\Models\User;
use Carbon\Carbon;

/**
 * A month's budget for one student: a limit per category (their own, or a suggested one
 * based on the admin's weekly limit) set against what they have spent so far.
 * Pass a date to look at a month other than the current one.
 */
class MonthlyBudget
{
    /** At or above this percent a spending category shows "Near limit". */
    public const NEAR_LIMIT = 85;

    private array $rows = [];
    private bool $hasCustom = false;

    public function __construct(private User $user, private ?Carbon $monthDate = null)
    {
        $start = $this->month()->copy()->startOfMonth()->toDateString();
        $end = $this->month()->copy()->endOfMonth()->toDateString();

        $spent = Expense::where('user_id', $user->id)
            ->whereDate('spent_on', '>=', $start)
            ->whereDate('spent_on', '<=', $end)
            ->get()
            ->groupBy('category')
            ->map(fn ($group) => (float) $group->sum('amount'));

        $saved = (float) SavingsDeposit::where('user_id', $user->id)
            ->whereDate('deposited_on', '>=', $start)
            ->whereDate('deposited_on', '<=', $end)
            ->sum('amount');

        $custom = BudgetLimit::where('user_id', $user->id)->pluck('monthly_amount', 'category_id');
        $this->hasCustom = $custom->isNotEmpty();

        foreach (Category::orderBy('id')->get() as $category) {
            $isSavings = (bool) $category->is_savings;
            $limit = $custom->has($category->id)
                ? (float) $custom[$category->id]
                : self::suggestedFor($category);

            $used = $isSavings ? $saved : (float) $spent->get($category->name, 0.0);

            $percent = $limit > 0 ? (int) round($used / $limit * 100) : ($used > 0 ? 100 : 0);

            $status = 'ok';
            if (! $isSavings) {
                if ($limit <= 0 && $used > 0) {
                    $status = 'over';
                } elseif ($percent > 100) {
                    $status = 'over';
                } elseif ($percent >= self::NEAR_LIMIT) {
                    $status = 'near';
                }
            }

            $this->rows[] = [
                'id'         => $category->id,
                'category'   => $category->name,
                'is_savings' => $isSavings,
                'limit'      => $limit,
                'spent'      => $used,
                'percent'    => $percent,
                'status'     => $status,
                'custom'     => $custom->has($category->id),
            ];
        }
    }

    /** The month being shown (the current one unless a date was passed in). */
    public function month(): Carbon
    {
        return $this->monthDate ?? now();
    }

    /** What a category's monthly amount would be if the student hasn't set one: the weekly limit x 52 / 12. */
    public static function suggestedFor(Category $category): float
    {
        return (float) round((float) $category->weekly_limit * 52 / 12);
    }

    /** One entry per category (spending categories and Savings). */
    public function rows(): array
    {
        return $this->rows;
    }

    /** The entry for one category by name, or null if that category isn't budgeted any more. */
    public function rowFor(string $category): ?array
    {
        foreach ($this->rows as $row) {
            if ($row['category'] === $category) {
                return $row;
            }
        }

        return null;
    }

    /** True once the student has saved their own amounts. */
    public function hasCustom(): bool
    {
        return $this->hasCustom;
    }

    private function spendingRows(): array
    {
        return array_filter($this->rows, fn ($row) => ! $row['is_savings']);
    }

    /** Total of the spending limits (Savings is a target, not a spending limit). */
    public function budget(): float
    {
        return (float) array_sum(array_column($this->spendingRows(), 'limit'));
    }

    public function spent(): float
    {
        return (float) array_sum(array_column($this->spendingRows(), 'spent'));
    }

    public function remaining(): float
    {
        return $this->budget() - $this->spent();
    }

    public function percentUsed(): int
    {
        return $this->budget() > 0 ? (int) round($this->spent() / $this->budget() * 100) : 0;
    }

    /** Days left in the month, counting today. */
    public function daysLeft(): int
    {
        return $this->month()->daysInMonth - $this->month()->day + 1;
    }

    /** What the student can spend each remaining day and still stay inside the budget. */
    public function dailyLeft(): float
    {
        return max(0, $this->remaining()) / max(1, $this->daysLeft());
    }
}
