<?php

namespace App\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Tambah transaksi (dokumen 6.5 dan 11.1). Juga dasar untuk UpdateTransactionRequest. */
class StoreTransactionRequest extends FormRequest
{
    /** Error bag terpisah (dokumen 11.7). */
    protected $errorBag = 'transaction';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => Format::digits($this->input('amount')),
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'type' => ['required', 'in:in,out'],
            'amount' => ['required', 'regex:/^[1-9]\d{0,11}$/'],
            'transaction_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:' . $this->minDate(),
                'before_or_equal:today',
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(
                    fn ($query) => $query
                        ->where('type', $this->input('type'))
                        ->where('code', '!=', 'invoice_payment')
                ),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ];

        return $rules + $this->extraRules();
    }

    /** Aturan tambahan khusus tambah (submission_key); Update mengosongkannya. */
    protected function extraRules(): array
    {
        return [
            'submission_key' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        $amount = __('Isi angka rupiah bulat lebih dari 0.');
        $date = __('Tanggal harus antara :start dan hari ini.', [
            'start' => Format::date($this->minDate()),
        ]);

        return [
            'amount.required' => $amount,
            'amount.regex' => $amount,
            'transaction_date.after_or_equal' => $date,
            'transaction_date.before_or_equal' => $date,
            'category_id.required' => __('Pilih kategori.'),
            'category_id.exists' => __('Pilih kategori yang sesuai dengan jenis transaksi.'),
            'submission_key.required' => __('Buka form baru lalu coba lagi.'),
            'submission_key.uuid' => __('Buka form baru lalu coba lagi.'),
        ];
    }

    /** Tanggal mulai catat milik pengguna (batas bawah tanggal transaksi, INV-4). */
    protected function minDate(): string
    {
        return $this->user()->businessProfile->opening_balance_date->toDateString();
    }
}
