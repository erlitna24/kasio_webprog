<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAlertSettingRequest;

class AlertSettingController extends Controller
{
    /**
     * Atur batas peringatan (A10). Tidak menyentuh data transaksi dan
     * tidak mengubah financial_data_updated_at (4.9).
     */
    public function update(UpdateAlertSettingRequest $request)
    {
        $user = $request->user();

        $setting = $user->alertSetting ?: $user->alertSetting()->make();
        $setting->forceFill($request->validated())->save();

        $query = $request->filled('month') ? ['month' => $request->input('month')] : [];

        return redirect()
            ->route('dashboard.index', $query)
            ->with('success', __('dashboard.settings_saved'));
    }
}
