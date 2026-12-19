<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    /**
     * Hide the "Did you spend anything today?" reminder until tomorrow.
     * "Yes, add it" also sends the student on to the Expenses page.
     */
    public function dismiss(Request $request)
    {
        $request->session()->put('reminder_dismissed_on', now()->toDateString());

        return $request->input('go') === 'expenses'
            ? redirect()->route('student.expenses')
            : back();
    }
}
