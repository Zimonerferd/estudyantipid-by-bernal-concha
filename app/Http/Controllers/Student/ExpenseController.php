<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        // This week (Monday to Sunday), same week the Dashboard talks about.
        $expenses = Expense::where('user_id', $request->user()->id)
            ->whereDate('spent_on', '>=', now()->startOfWeek()->toDateString())
            ->whereDate('spent_on', '<=', now()->endOfWeek()->toDateString())
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->get();

        return view('student.expenses', [
            'expenses'   => $expenses,
            'total'      => $expenses->sum('amount'),
            'categories' => $this->categoryNames(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'    => ['required', 'string', 'max:100'],
            'amount'   => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'category' => ['required', Rule::in($this->categoryNames()->all())],
        ]);

        Expense::create([
            ...$data,
            'user_id'  => $request->user()->id,
            'spent_on' => now()->toDateString(),
        ]);

        return redirect()->route('student.expenses');
    }

    public function edit(Request $request, Expense $expense)
    {
        $this->authorizeOwner($request, $expense);

        // Keep the expense's current category selectable even if an admin has since removed it.
        $categories = $this->categoryNames()->push($expense->category)->unique()->values();

        return view('student.expense-edit', [
            'expense'    => $expense,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorizeOwner($request, $expense);

        $allowed = $this->categoryNames()->push($expense->category)->unique()->all();

        $data = $request->validate([
            'title'    => ['required', 'string', 'max:100'],
            'amount'   => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'category' => ['required', Rule::in($allowed)],
            'spent_on' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['spent_on' => 'date']);

        $expense->update($data);

        return $this->finish($request);
    }

    public function destroy(Request $request, Expense $expense)
    {
        $this->authorizeOwner($request, $expense);

        $expense->delete();

        return $this->finish($request);
    }

    /** After an edit or delete: back to Transactions if that's where the student came from. */
    private function finish(Request $request)
    {
        return $request->input('return') === 'transactions'
            ? redirect()->route('student.transactions')
            : redirect()->route('student.expenses');
    }

    /** Students can only touch their own expenses. */
    private function authorizeOwner(Request $request, Expense $expense): void
    {
        abort_unless((int) $expense->user_id === (int) $request->user()->id, 404);
    }

    /** Categories an admin has set up (everything except Savings). */
    private function categoryNames()
    {
        return Category::spending()->orderBy('id')->pluck('name');
    }
}
