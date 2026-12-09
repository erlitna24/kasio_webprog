<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** H7 Tagihan (dokumen 6.7). Popup dibuka server lewat $pageData['modal'] (dokumen 11.7). */
class InvoiceController extends Controller
{
    private const STATUSES = ['open', 'overdue', 'paid'];

    private const DETAIL_MODALS = ['detail', 'payment_create', 'payment_delete', 'delete'];

    public function __construct(private InvoiceService $service)
    {
    }

    public function index(Request $request)
    {
        return $this->page($request, null);
    }

    public function create(Request $request)
    {
        return $this->page($request, 'create');
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->service->createWithInitialPayment($request->user(), $request->validated());

        return redirect()
            ->route('invoices.index', $this->filters($request))
            ->with('success', $invoice->wasRecentlyCreated
                ? __('invoices.flash.invoice_saved')
                : __('Data ini sudah tersimpan sebelumnya.'));
    }

    public function show(Request $request, Invoice $invoice)
    {
        Gate::authorize('view', $invoice);

        $modal = $request->query('modal', 'detail');
        $modal = in_array($modal, self::DETAIL_MODALS, true) ? $modal : 'detail';

        $payment = null;
        if ($modal === 'payment_delete') {
            // Pembayaran harus milik tagihan ini; selain itu 404.
            $payment = $invoice->payments()->findOrFail((int) $request->query('payment'));
        }

        return $this->page($request, $modal, $invoice, $payment);
    }

    public function destroy(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('delete', $invoice);

        if (! $this->service->delete($request->user(), $invoice)) {
            // Popup hapus akan menampilkan keadaan "Tagihan belum bisa dihapus".
            return redirect()
                ->route('invoices.show', ['invoice' => $invoice->id, 'modal' => 'delete'] + $this->filters($request))
                ->with('error', __('invoices.delete_refused.title'));
        }

        return redirect()
            ->route('invoices.index', $this->filters($request))
            ->with('success', __('Data dihapus.'));
    }

    private function page(Request $request, ?string $modal, ?Invoice $invoice = null, ?InvoicePayment $payment = null)
    {
        $user = $request->user();
        $today = now()->toDateString();
        $status = $this->status($request);

        $lists = $this->service->pageLists($user, $status, $today);
        $selected = $invoice ? $this->service->detail($user, $invoice, $today) : null;

        // Catat pembayaran hanya bila masih ada sisa.
        if ($selected && $modal === 'payment_create' && $selected['invoice']['status'] === 'paid') {
            $modal = 'detail';
        }

        return view('invoices.index', [
            'pageData' => [
                'filters' => ['status' => $status],
                'invoices' => $lists['invoices'],
                'paid_this_month' => $lists['paid_this_month'],
                'tab_counts' => $lists['tab_counts'],
                'summary' => $lists['summary'],
                'has_any' => $user->invoices()->exists(),
                'selected_invoice' => $selected,
                'selected_payment' => $payment ? [
                    'id' => $payment->id,
                    'amount' => $payment->amount,
                    'payment_date' => $payment->payment_date->toDateString(),
                    'note' => $payment->note,
                ] : null,
                'modal' => $modal,
                'today' => $today,
                'opening_balance_date' => $user->businessProfile->opening_balance_date->toDateString(),
            ],
        ]);
    }

    private function status(Request $request): string
    {
        $status = $request->query('status', 'open');

        return in_array($status, self::STATUSES, true) ? $status : 'open';
    }

    /** Tab yang dipertahankan setelah aksi (dokumen 11.7). */
    private function filters(Request $request): array
    {
        $status = $this->status($request);

        return $status === 'open' ? [] : ['status' => $status];
    }
}
