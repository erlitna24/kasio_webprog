<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoicePaymentRequest;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Pembayaran tagihan: DP, cicilan, pelunasan (dokumen 6.7, INV-1). */
class InvoicePaymentController extends Controller
{
    public function __construct(private InvoiceService $service)
    {
    }

    public function store(StoreInvoicePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $payment = $this->service->recordPayment($request->user(), $invoice, $request->validated());

        return redirect()
            ->route('invoices.index', $this->filters($request))
            ->with('success', $payment->wasRecentlyCreated
                ? __('invoices.flash.payment_saved')
                : __('Data ini sudah tersimpan sebelumnya.'));
    }

    /** scopeBindings: pembayaran harus milik tagihan di URL. */
    public function destroy(Request $request, Invoice $invoice, InvoicePayment $payment): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $this->service->deletePayment($request->user(), $invoice, $payment);

        // Kembali ke detail tagihan supaya sisa terbaru langsung terlihat.
        return redirect()
            ->route('invoices.show', ['invoice' => $invoice->id] + $this->filters($request))
            ->with('success', __('Data dihapus.'));
    }

    private function filters(Request $request): array
    {
        $status = $request->query('status');

        return in_array($status, ['overdue', 'paid'], true) ? ['status' => $status] : [];
    }
}
