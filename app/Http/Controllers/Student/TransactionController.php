<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\TransactionLog;
use App\Services\Wallet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TransactionController extends Controller
{
    private const PER_PAGE = 20;
    private const TYPES = ['income', 'expense', 'savings'];

    public function index(Request $request)
    {
        $user = $request->user();

        $all = TransactionLog::forUser($user);
        $filtered = TransactionLog::filter($all, $this->filters($request));

        $page = max(1, $request->integer('page', 1));
        $newestFirst = $filtered->reverse()->values();

        $transactions = new LengthAwarePaginator(
            $newestFirst->forPage($page, self::PER_PAGE)->values(),
            $newestFirst->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Category dropdown: the admin's categories plus anything already used in the student's history
        $categories = Category::orderBy('id')->pluck('name')
            ->merge($all->pluck('category')->filter())
            ->unique()
            ->values();

        return view('student.transactions', [
            'transactions' => $transactions,
            'categories'   => $categories,
            'wallet'       => new Wallet($user),
            'input'        => $this->rawInput($request),
            'totalIn'      => (float) $filtered->where('kind', 'income')->sum('amount'),
            'totalOut'     => (float) $filtered->whereIn('kind', ['expense', 'savings'])->sum('amount'),
            'count'        => $filtered->count(),
        ]);
    }

    /** Download what the filters currently show as a CSV (oldest first, with the running balance). */
    public function export(Request $request)
    {
        $rows = TransactionLog::filter(TransactionLog::forUser($request->user()), $this->filters($request));

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads the file as UTF-8

            fputcsv($out, ['Date', 'Type', 'Description', 'Category', 'Amount (PHP)', 'Balance after (PHP)'], ',', '"', '');

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['date']->toDateString(),
                    ['income' => 'Money in', 'expense' => 'Expense', 'savings' => 'Savings'][$r['kind']],
                    $this->safe($r['title']),
                    $this->safe($r['category'] ?? ''),
                    number_format($r['signed'], 2, '.', ''),
                    number_format($r['balance'], 2, '.', ''),
                ], ',', '"', '');
            }

            fclose($out);
        }, 'estudyantipid-transactions-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** The filters, cleaned up so TransactionLog::filter() can use them. */
    private function filters(Request $request): array
    {
        $type = $request->string('type')->toString();

        return [
            'type'     => in_array($type, self::TYPES, true) ? $type : null,
            'category' => trim($request->string('category')->toString()) ?: null,
            'from'     => $this->parseDate($request->string('from')->toString()),
            'to'       => $this->parseDate($request->string('to')->toString()),
            'q'        => trim($request->string('q')->toString()),
        ];
    }

    /** What to put back into the filter form. */
    private function rawInput(Request $request): array
    {
        return [
            'type'     => $request->string('type')->toString(),
            'category' => $request->string('category')->toString(),
            'from'     => $request->string('from')->toString(),
            'to'       => $request->string('to')->toString(),
            'q'        => $request->string('q')->toString(),
        ];
    }

    private function parseDate(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Stops a title like "=SUM(...)" from running as a formula when the CSV is opened in Excel. */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
