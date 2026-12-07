<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAlertSettingRequest extends FormRequest
{
    /** Error bag terpisah supaya modal Atur batas dibuka kembali (11.7). */
    protected $errorBag = 'alert_settings';

    public function authorize(): bool
    {
        return true; // route sudah di belakang auth + business.ready; pemilik = pengguna login
    }

    public function rules(): array
    {
        return [
            'expense_increase_threshold' => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
            'critical_days' => ['required', 'integer', 'min:1', 'max:365'],
            'safe_days' => ['required', 'integer', 'gt:critical_days', 'max:730'],
        ];
    }

    public function attributes(): array
    {
        return [
            'expense_increase_threshold' => __('dashboard.settings.threshold'),
            'critical_days' => __('dashboard.settings.critical_days'),
            'safe_days' => __('dashboard.settings.safe_days'),
        ];
    }

    public function messages(): array
    {
        return [
            'safe_days.gt' => __('dashboard.settings.safe_gt'),
        ];
    }
}
