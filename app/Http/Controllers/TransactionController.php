<?php

namespace App\Http\Controllers;

use App\Exceptions\TransactionLinkedException;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\TransactionService;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    public function __construct(private TransactionService $service)
    {
    }

    public function index(Request $request)
    {
        return $this->page($request, null, null);
    }

    public function show(Request $request, Transaction $transaction)
    {
        Gate::authorize('view', $transaction);

        if ($transaction->isLinkedToInvoice()) {
            return $this->toInvoice($transaction);
        }

        return $this->page($request, $transaction, 'detail');
    }

    public function edit(Request $request, Transaction $transaction)
    {
        Gate::authorize('update', $transaction);

        if ($transaction->isLinkedToInvoice()) {
            return $this->toInvoice($transaction)->with('error', __('Ubah transaksi ini dari menu Tagihan.'));
        }

        return $this->page($request, $transaction, 'edit');
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        [$transaction, $created] = $this->service->createManual($request->user(), $request->validated());

        $redirect = redirect()->route('transactions.index', $this->filterQuery($request));

        if (! $created) {
            return $redirect->with('success', __('Data ini sudah tersimpan sebelumnya.'));
        }

        $redirect->with('success', __('Transaksi tersimpan.'));

        // Tanggalnya di luar bulan/jenis yang sedang dilihat: beri tautan ke bulannya.
        $month = $transaction->transaction_date->format('Y-m');
        $viewedMonth = $request->query('month', now()->format('Y-m'));
        $viewedType = $request->query('type', 'all');

        if ($month !== $viewedMonth || ($viewedType !== 'all' && $viewedType !== $transaction->type)) {
            $redirect->with('success_link', [
                'url' => route('transactions.index', ['month' => $month]),
                'label' => __('Lihat :month', ['month' => Format::month($month)]),
            ]);
        }

        return $redirect;
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $redirect = redirect()->route('transactions.index', $this->filterQuery($request));

        try {
            $this->service->updateManual($request->user(), $transaction, $request->validated());
        } catch (TransactionLinkedException) {
            return $redirect->with('error', __('Ubah transaksi ini dari menu Tagihan.'));
        }

        return $redirect->with('success', __('Perubahan tersimpan.'));
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $redirect = redirect()->route('transactions.index', $this->filterQuery($request));

        try {
            $this->service->deleteManual($request->user(), $transaction);
        } catch (TransactionLinkedException) {
            return $redirect->with('error', __('Ubah transaksi ini dari menu Tagihan.'));
        }

        return $redirect->with('success', __('Data dihapus.'));
    }

    /** Bangun halaman daftar; $modal = null | detail | edit (dokumen 11.7). */
    private function page(Request $request, ?Transaction $selected, ?string $modal)
    {
        $user = $request->user();
        $profile = $user->businessProfile;
        $currentMonth = now()->format('Y-m');

        $validator = Validator::make($request->query(), [
            'month' => [
                'nullable',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
                function ($attribute, $value, $fail) use ($currentMonth) {
                    if ($value > $currentMonth) {
                        $fail(__('Bulan tidak boleh di masa depan.'));
                    }
                },
            ],
            'type' => ['nullable', 'in:all,in,out'],
            'category_id' => ['nullable', 'integer'],
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('transactions.index')
                ->with('error', __('Saringan tidak valid. Menampilkan bulan ini.'));
        }

        $month = $request->query('month')
            ?? ($selected ? $selected->transaction_date->format('Y-m') : $currentMonth);
        $type = $request->query('type', 'all');

        // Saringan kategori (dari Arus Kas, Beranda, peringatan, atau pilihan kategori). Jenis ikut kategori.
        $filterCategory = $request->filled('category_id')
            ? Category::query()->find((int) $request->query('category_id'))
            : null;
        if ($filterCategory) {
            $type = $filterCategory->type;
        }

        $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $monthQuery = Transaction::query()
            ->where('user_id', $user->id)
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($type !== 'all', fn ($query) => $query->where('type', $type))
            ->when($filterCategory, fn ($query) => $query->where('category_id', $filterCategory->id));

        $rows = (clone $monthQuery)
            ->with(['category', 'invoicePayment.invoice'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        $totals = (clone $monthQuery)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) AS total_income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) AS total_expense")
            ->first();

        $income = (string) $totals->total_income;
        $expense = (string) $totals->total_expense;

        $categories = Category::query()->orderBy('type')->orderBy('id')->get();
        $categoryRow = fn (Category $category) => [
            'id' => $category->id,
            'code' => $category->code,
            'name' => $category->name,
            'type' => $category->type,
        ];

        if ($selected) {
            $selected->loadMissing(['category', 'invoicePayment.invoice']);
        }

        return view('transactions.index', [
            'pageData' => [
                'filters' => ['month' => $month, 'type' => $type, 'category_id' => $filterCategory?->id],
                'filter_category' => $filterCategory ? $categoryRow($filterCategory) : null,
                'transactions' => $rows->map(fn (Transaction $t) => $this->row($t))->all(),
                'summary' => [
                    'total_income' => $income,
                    'total_expense' => $expense,
                    'net_cashflow' => number_format((float) $income - (float) $expense, 2, '.', ''),
                    'is_filtered' => $type !== 'all' || $filterCategory !== null,
                ],
                'form_categories' => $categories
                    ->where('code', '!=', 'invoice_payment')
                    ->map($categoryRow)->values()->all(),
                'filter_categories' => $categories->map($categoryRow)->values()->all(),
                'selected_transaction' => $selected ? $this->row($selected) : null,
                'modal' => $modal,
            ],
            'hasAny' => Transaction::where('user_id', $user->id)->exists(),
            'monthOptions' => $this->monthOptions($profile->opening_balance_date->format('Y-m'), $currentMonth, $month),
            'minDate' => $profile->opening_balance_date->toDateString(),
            'today' => now()->toDateString(),
            'submissionKey' => (string) Str::uuid(),
        ]);
    }

    /** Pilihan bulan untuk saringan: dari bulan mulai catat sampai bulan ini, terbaru dulu. */
    private function monthOptions(string $firstMonth, string $currentMonth, string $selected): array
    {
        $months = [];
        $cursor = Carbon::createFromFormat('!Y-m', $currentMonth);
        $first = min($firstMonth, $selected);

        while ($cursor->format('Y-m') >= $first && count($months) < 120) {
            $months[] = $cursor->format('Y-m');
            $cursor->subMonthNoOverflow();
        }

        return $months;
    }

    /** transaction_row (dokumen 11.4). */
    private function row(Transaction $transaction): array
    {
        $payment = $transaction->invoicePayment;
        $invoice = $payment?->invoice;

        return [
            'id' => $transaction->id,
            'type' => $transaction->type,
            'amount' => (string) $transaction->amount,
            'transaction_date' => $transaction->transaction_date->toDateString(),
            'category' => [
                'id' => $transaction->category->id,
                'code' => $transaction->category->code,
                'name' => $transaction->category->name,
            ],
            'description' => $transaction->description,
            'invoice' => $payment ? [
                'id' => $invoice?->id,
                'invoice_number' => $invoice?->invoice_number,
                'customer_name' => $invoice?->customer_name,
                'payment_note' => $payment->note,
            ] : null,
        ];
    }

    /** Saringan (bulan, jenis) dibawa lewat query string supaya tidak hilang setelah aksi. */
    private function filterQuery(Request $request): array
    {
        return Arr::only($request->query(), ['month', 'type', 'category_id']);
    }

    private function toInvoice(Transaction $transaction): RedirectResponse
    {
        $invoiceId = $transaction->invoicePayment?->invoice_id;

        if ($invoiceId) {
            return redirect()->route('invoices.show', $invoiceId);
        }

        return redirect()->route('invoices.index');
    }
}
