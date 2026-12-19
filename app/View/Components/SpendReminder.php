<?php

namespace App\View\Components;

use App\Models\Expense;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * A banner asking "Did you spend anything today?" when a student hasn't logged an expense today.
 * It goes away once an expense is added, or for the rest of the day after "No, nothing today".
 */
class SpendReminder extends Component
{
    public bool $show = false;

    public function __construct()
    {
        $user = auth()->user();

        if (! $user || $user->role !== 'student') {
            return;
        }

        if (session('reminder_dismissed_on') === now()->toDateString()) {
            return;
        }

        $this->show = ! Expense::where('user_id', $user->id)
            ->whereDate('spent_on', now()->toDateString())
            ->exists();
    }

    public function render(): View
    {
        return view('components.spend-reminder');
    }
}
