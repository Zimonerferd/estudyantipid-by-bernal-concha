<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\BudgetLimit;
use App\Models\Category;
use App\Services\MonthlyBudget;
use Illuminate\Http\Request;

class MonthlyBudgetController extends Controller
{
    public function index(Request $request)
    {
        $budget = new MonthlyBudget($request->user());

        return view('student.monthly-budget', [
            'budget'     => $budget,
            'rows'       => $budget->rows(),
            'monthLabel' => $budget->month()->format('F Y'),
        ]);
    }

    /** Save the student's own monthly amount for every category. */
    public function update(Request $request)
    {
        $categories = Category::orderBy('id')->get();

        $rules = [];
        $names = [];
        foreach ($categories as $category) {
            $rules["limits.{$category->id}"] = ['required', 'numeric', 'min:0', 'max:1000000'];
            $names["limits.{$category->id}"] = $category->name . ' amount';
        }

        $data = $request->validate($rules, [], $names);

        foreach ($categories as $category) {
            BudgetLimit::updateOrCreate(
                ['user_id' => $request->user()->id, 'category_id' => $category->id],
                ['monthly_amount' => $data['limits'][$category->id]]
            );
        }

        return redirect()->route('student.monthly')->with('status', 'saved');
    }

    /** Go back to the suggested amounts. */
    public function reset(Request $request)
    {
        BudgetLimit::where('user_id', $request->user()->id)->delete();

        return redirect()->route('student.monthly')->with('status', 'reset');
    }
}
