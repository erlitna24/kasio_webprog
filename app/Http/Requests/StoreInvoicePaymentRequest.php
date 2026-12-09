<?php

namespace App\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Catat pembayaran tagihan (dokumen 6.7 dan 11.2).
 * Hanya memeriksa format. Sisa tagihan dan kirim ulang diperiksa InvoiceService setelah lock.
 */
class StoreInvoicePaymentRequest extends FormRequest
{
    protected $errorBag = 'payment';

    public function authorize(): bool
    {
        // Tagihan milik orang lain -> 404, sebelum validasi apa pun.
        Gate::authorize('update', $this->route('invoice'));

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['amount' => Format::digits($this->input('amount'))]);
    }

    public function rules(): array
    {
        return [
            'submission_key' => ['required', 'uuid'],
            'amount' => ['required', 'regex:/^[1-9]\d{0,11}$/'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $this->minDate(), 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        $amount = __('Isi angka rupiah bulat lebih dari 0.');
        $date = __('Tanggal harus antara :start dan hari ini.', ['start' => Format::date($this->minDate())]);
        $expired = __('Buka form baru lalu coba lagi.');

        return [
            'amount.required' => $amount,
            'amount.regex' => $amount,
            'payment_date.after_or_equal' => $date,
            'payment_date.before_or_equal' => $date,
            'submission_key.required' => $expired,
            'submission_key.uuid' => $expired,
        ];
    }

    public function attributes(): array
    {
        return __('invoices.attributes');
    }

    /** Gagal validasi: kembali ke popup Catat pembayaran. */
    protected function getRedirectUrl(): string
    {
        return route('invoices.show', [
            'invoice' => $this->route('invoice'),
            'modal' => 'payment_create',
        ] + Arr::only($this->query(), ['status', 'from']));
    }

    /** Pembayaran tidak boleh sebelum tanggal tagihan. */
    private function minDate(): string
    {
        return $this->route('invoice')->invoice_date->toDateString();
    }
}
