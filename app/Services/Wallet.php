<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Income;
use App\Models\SavingsDeposit;
use App\Models\User;

/**
 * A student's running balance:
 *   money added  -  everything spent  -  everything moved into savings goals
 */
class Wallet
{
    private float $income;
    private float $spent;
    private float $saved;

    public function __construct(User $user)
    {
        $this->income = (float) Income::where('user_id', $user->id)->sum('amount');
        $this->spent = (float) Expense::where('user_id', $user->id)->sum('amount');
        $this->saved = (float) SavingsDeposit::where('user_id', $user->id)->sum('amount');
    }

    public function income(): float
    {
        return $this->income;
    }

    public function spent(): float
    {
        return $this->spent;
    }

    public function saved(): float
    {
        return $this->saved;
    }

    public function balance(): float
    {
        return $this->income - $this->spent - $this->saved;
    }

    /** False until the student has added money at least once. */
    public function hasIncome(): bool
    {
        return $this->income > 0;
    }
}
