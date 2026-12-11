<?php

use App\Http\Controllers\AlertSettingController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\CashflowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoicePaymentController;
use App\Http\Controllers\TransactionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Parameter ID hanya angka.
Route::pattern('transaction', '[0-9]+');
Route::pattern('invoice', '[0-9]+');
Route::pattern('payment', '[0-9]+');

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard.index')
    : redirect()->route('login'))->name('home');

// Route masuk/daftar/keluar dari laravel/ui. Jangan ditulis ulang.
// Ganti bahasa: boleh diakses tamu maupun pengguna yang sudah masuk.
Route::post('/locale', function (Request $request) {
    $data = $request->validate(['locale' => ['required', 'in:id,en']]);

    return back()->withCookie(cookie()->forever('locale', $data['locale']));
})->name('locale.update');

Auth::routes(['reset' => false, 'confirm' => false, 'verify' => false]);

Route::middleware('auth')->group(function () {
    // Setup usaha: boleh dibuka sebelum profil ada.
    Route::get('/setup', [BusinessProfileController::class, 'setup'])->name('business.setup');
    Route::post('/setup', [BusinessProfileController::class, 'store'])->name('business.store');
    Route::patch('/setup', [BusinessProfileController::class, 'update'])->name('business.update');

    // Semua menu keuangan: wajib setup dulu.
    Route::middleware('business.ready')->group(function () {
        // ---- Orang 2: Beranda dan Arus Kas ----
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::patch('/alert-settings', [AlertSettingController::class, 'update'])->name('alert-settings.update');
        Route::get('/cashflow', [CashflowController::class, 'index'])->name('cashflow.index');

        // ---- Orang 3: Tagihan ----
        // /invoices/create didaftarkan sebelum parameter dinamis.
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
        Route::post('/invoices/{invoice}/payments', [InvoicePaymentController::class, 'store'])->name('invoice-payments.store');
        Route::delete('/invoices/{invoice}/payments/{payment}', [InvoicePaymentController::class, 'destroy'])
            ->scopeBindings()->name('invoice-payments.destroy');

        // ---- Orang 1: Transaksi ----
        Route::resource('transactions', TransactionController::class)
            ->only(['index', 'store', 'show', 'edit', 'update', 'destroy']);
    });
});
