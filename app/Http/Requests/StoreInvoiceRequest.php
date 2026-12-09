<?php

namespace App\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

/**
 * Tagihan baru + uang muka opsional (dokumen 6.7 dan 11.2).
 * Hanya memeriksa format. Uang muka > nilai dan kirim ulang diperiksa InvoiceService setelah lock.
 */
class StoreInvoiceRequest extends FormRequest
{
    /** Error bag terpisah (dokumen 11.7). */
    protected $errorBag = 'invoice';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $down = Format::digits($this->input('initial_payment_amount'));

        $hasDown = ltrim($down, '0') !== '';

        $this->merge([
            'total_amount' => Format::digits($this->input('total_amount')),
            // Kosong atau 0 = tanpa uang muka: jangan buat pembayaran bernilai nol,
            // dan abaikan tanggal/key uang muka supaya tidak memunculkan error yang tidak relevan.
            'initial_payment_amount' => $hasDown ? $down : null,
            'initial_payment_date' => $hasDown ? $this->input('initial_payment_date') : null,
            'initial_payment_key' => $hasDown ? $this->input('initial_payment_key') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'submission_key' => ['required', 'uuid'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:25', 'regex:/^[0-9 +\-]+$/'],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $this->minDate(), 'before_or_equal:today'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:invoice_date'],
            'total_amount' => ['required', 'regex:/^[1-9]\d{0,11}$/'],
            'description' => ['nullable', 'string', 'max:255'],
            'initial_payment_amount' => ['nullable', 'regex:/^[1-9]\d{0,11}$/'],
            'initial_payment_date' => ['nullable', 'required_with:initial_payment_amount', 'date_format:Y-m-d', 'after_or_equal:invoice_date', 'before_or_equal:today'],
            'initial_payment_key' => ['nullable', 'required_with:initial_payment_amount', 'uuid', 'different:submission_key'],
        ];
    }

    public function messages(): array
    {
        $amount = __('Isi angka rupiah bulat lebih dari 0.');
        $date = __('Tanggal harus antara :start dan hari ini.', ['start' => Format::date($this->minDate())]);
        $invoiceDate = $this->input('invoice_date');
        $paymentDate = __('Tanggal harus antara :start dan hari ini.', [
            'start' => Format::date($this->isDate($invoiceDate) ? $invoiceDate : $this->minDate()),
        ]);
        $expired = __('Buka form baru lalu coba lagi.');

        return [
            'invoice_date.after_or_equal' => $date,
            'invoice_date.before_or_equal' => $date,
            'due_date.after_or_equal' => __('invoices.validation.due_before_invoice'),
            'customer_phone.regex' => __('invoices.validation.phone_invalid'),
            'total_amount.required' => $amount,
            'total_amount.regex' => $amount,
            'initial_payment_amount.regex' => $amount,
            'initial_payment_date.required_with' => __('invoices.validation.down_payment_date_required'),
            'initial_payment_date.after_or_equal' => $paymentDate,
            'initial_payment_date.before_or_equal' => $paymentDate,
            'submission_key.required' => $expired,
            'submission_key.uuid' => $expired,
            'initial_payment_key.required_with' => $expired,
            'initial_payment_key.uuid' => $expired,
            'initial_payment_key.different' => $expired,
        ];
    }

    public function attributes(): array
    {
        return __('invoices.attributes');
    }

    /** Gagal validasi: kembali ke URL form supaya modal terbuka lagi (dokumen 11.7). */
    protected function getRedirectUrl(): string
    {
        return route('invoices.create', Arr::only($this->query(), ['status']));
    }

    /** Tanggal mulai catat milik pengguna (batas bawah tanggal tagihan, INV-4). */
    protected function minDate(): string
    {
        return $this->user()->businessProfile->opening_balance_date->toDateString();
    }

    private function isDate(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
