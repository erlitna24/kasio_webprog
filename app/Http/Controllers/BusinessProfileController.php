<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessProfileRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BusinessProfileController extends Controller
{
    /** GET /setup: form pertama, atau form ubah usaha bila profil sudah ada. */
    public function setup(Request $request)
    {
        $profile = $request->user()->businessProfile;

        return view('business.setup', [
            'pageData' => [
                'business_profile' => $profile ? [
                    'business_name' => $profile->business_name,
                    'opening_balance' => explode('.', (string) $profile->opening_balance)[0],
                    'opening_balance_date' => $profile->opening_balance_date->toDateString(),
                ] : null,
                'date_locked' => $profile ? $profile->hasFinancialRecords() : false,
            ],
            'today' => now()->toDateString(),
        ]);
    }

    /** POST /setup: profil + pengaturan peringatan default dalam satu database transaction. */
    public function store(StoreBusinessProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->businessProfile()->exists()) {
            return redirect()->route('business.setup');
        }

        try {
            DB::transaction(function () use ($user, $request) {
                $profile = $user->businessProfile()->create($request->validated());
                $profile->touchFinancialData(); // setup pertama mengisi "Terakhir diperbarui"

                $user->alertSetting()->firstOrCreate([]); // default 20% / 14 hari / 30 hari dari database
            });
        } catch (UniqueConstraintViolationException) {
            // Klik ganda: profil sudah terbuat, lanjutkan saja.
        }

        return redirect()
            ->route('dashboard.index')
            ->with('success', __('Usaha tersimpan. Silakan mulai mencatat.'));
    }

    /** PATCH /setup: nama dan saldo awal boleh diubah; tanggal mulai terkunci bila sudah ada data. */
    public function update(StoreBusinessProfileRequest $request): RedirectResponse
    {
        $profile = $request->user()->businessProfile;

        if (! $profile) {
            return redirect()->route('business.setup');
        }

        $data = $request->validated();

        if (array_key_exists('opening_balance_date', $data)) {
            if ($data['opening_balance_date'] === $profile->opening_balance_date->toDateString()) {
                unset($data['opening_balance_date']); // tidak berubah
            } elseif ($profile->hasFinancialRecords()) {
                throw ValidationException::withMessages([
                    'opening_balance_date' => __('Terkunci karena sudah ada catatan keuangan.'),
                ]);
            }
        }

        $balanceChanged = (int) explode('.', (string) $profile->opening_balance)[0] !== (int) $data['opening_balance']
            || isset($data['opening_balance_date']);

        DB::transaction(function () use ($profile, $data, $balanceChanged) {
            $profile->fill($data)->save();

            // Mengubah nama saja TIDAK mengubah "Terakhir diperbarui" (dokumen 4.9).
            if ($balanceChanged) {
                $profile->touchFinancialData();
            }
        });

        return redirect()
            ->route('dashboard.index')
            ->with('success', __('Perubahan tersimpan.'));
    }
}
