<?php

namespace App\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dipakai untuk Setup pertama (POST) dan Ubah usaha (PATCH).
 * Pada PATCH tanggal mulai opsional (field dinonaktifkan di form bila terkunci).
 */
class StoreBusinessProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'opening_balance' => Format::digits($this->input('opening_balance')),
        ]);
    }

    public function rules(): array
    {
        $dateRules = ['date_format:Y-m-d', 'before_or_equal:today'];

        return [
            'business_name' => ['required', 'string', 'max:150'],
            'opening_balance' => ['required', 'regex:/^\d{1,12}$/'],
            'opening_balance_date' => $this->isMethod('patch')
                ? array_merge(['sometimes'], $dateRules)
                : array_merge(['required'], $dateRules),
        ];
    }

    public function messages(): array
    {
        return [
            'opening_balance.required' => __('Isi angka rupiah bulat, 0 atau lebih.'),
            'opening_balance.regex' => __('Isi angka rupiah bulat, 0 atau lebih.'),
            'opening_balance_date.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
        ];
    }
}
