<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Income;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MoneyController extends Controller
{
    /** Where the money came from (the "Source" dropdown). */
    private const SOURCES = ['Allowance', 'Part-time job', 'Gift', 'Savings withdrawal', 'Other'];

    public function index(Request $request)
    {
        $user = $request->user();

        return view('student.money', [
            'wallet'  => new Wallet($user),
            'sources' => self::SOURCES,
            'incomes' => Income::where('user_id', $user->id)
                ->orderByDesc('received_on')
                ->orderByDesc('id')
                ->take(50)
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'amount'      => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'source'      => ['required', Rule::in(self::SOURCES)],
            'received_on' => ['nullable', 'date', 'before_or_equal:today'],
        ], [], ['received_on' => 'date']);

        Income::create([
            ...$data,
            'user_id'     => $request->user()->id,
            'received_on' => $data['received_on'] ?? now()->toDateString(),
        ]);

        return redirect()->route('student.money');
    }

    public function edit(Request $request, Income $income)
    {
        $this->authorizeOwner($request, $income);

        return view('student.money-edit', [
            'income'  => $income,
            'sources' => collect(self::SOURCES)->push($income->source)->unique()->values(),
        ]);
    }

    public function update(Request $request, Income $income)
    {
        $this->authorizeOwner($request, $income);

        $data = $request->validate([
            'amount'      => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'source'      => ['required', Rule::in(array_merge(self::SOURCES, [$income->source]))],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['received_on' => 'date']);

        $income->update($data);

        return $this->finish($request);
    }

    public function destroy(Request $request, Income $income)
    {
        $this->authorizeOwner($request, $income);

        $income->delete();

        return $this->finish($request);
    }

    /** After an edit or delete: back to Transactions if that's where the student came from. */
    private function finish(Request $request)
    {
        return $request->input('return') === 'transactions'
            ? redirect()->route('student.transactions')
            : redirect()->route('student.money');
    }

    /** Students can only touch their own entries. */
    private function authorizeOwner(Request $request, Income $income): void
    {
        abort_unless((int) $income->user_id === (int) $request->user()->id, 404);
    }
}
