<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Expense;
use App\Services\MonthlyBudget;
use App\Services\Wallet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
            'spent_on' => ['nullable', 'date', 'before_or_equal:today'],
        ], [], ['spent_on' => 'date']);

        $date = isset($data['spent_on']) ? Carbon::parse($data['spent_on']) : now();

        $this->enforceLimits($request, (float) $data['amount'], $data['category'], $date);

        Expense::create([
            ...$data,
            'user_id'  => $request->user()->id,
            'spent_on' => $date->toDateString(),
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

        $this->enforceLimits($request, (float) $data['amount'], $data['category'], Carbon::parse($data['spent_on']), $expense);

        $expense->update($data);

        return $this->finish($request);
    }

    public function destroy(Request $request, Expense $expense)
    {
        $this->authorizeOwner($request, $expense);

        $expense->delete();

        return $this->finish($request);
    }

    /**
     * Two rules stop overspending:
     *  1. You can't spend more than the money you have (once you've added any money).
     *  2. You can't spend more than what's left in that category's monthly limit.
     * When editing, the expense's old amount is given back first so it isn't counted twice.
     */
    private function enforceLimits(Request $request, float $amount, string $category, Carbon $date, ?Expense $editing = null): void
    {
        $user = $request->user();

        // 1. Balance
        $wallet = new Wallet($user);
        if ($wallet->hasIncome()) {
            $available = $wallet->balance() + ($editing ? (float) $editing->amount : 0.0);

            if ($amount > $available + 0.004) {
                $this->refuse($available <= 0
                    ? 'Your balance is ₱0, so you can’t add more expenses. Add money first.'
                    : 'You only have ' . $this->peso($available) . ' left in your balance. Enter that or less, or add money first.');
            }
        }

        // 2. Category limit for the month of the expense
        $row = (new MonthlyBudget($user, $date))->rowFor($category);

        if ($row) {
            $remaining = $row['limit'] - $row['spent'];

            if ($editing && $editing->category === $category && $editing->spent_on->isSameMonth($date)) {
                $remaining += (float) $editing->amount;
            }

            if ($amount > $remaining + 0.004) {
                $month = $date->format('F');

                $this->refuse($remaining <= 0
                    ? "You’ve reached your {$category} budget for {$month}. Raise it on the Monthly budget page to add more."
                    : 'Only ' . $this->peso($remaining) . " is left in your {$category} budget for {$month}. Enter that or less, or raise the limit on the Monthly budget page.");
            }
        }
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['amount' => $message]);
    }

    private function peso(float $n): string
    {
        return '₱' . (fmod($n, 1) == 0 ? number_format($n) : number_format($n, 2));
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
