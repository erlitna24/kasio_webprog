<?php

use App\Http\Controllers\AlertSettingController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\CashflowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransactionController;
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

        // ---- Orang 3: Tagihan (SEMENTARA, ganti dengan InvoiceController + route pembayaran, dokumen 11.6) ----
        // invoices.show sudah dipakai peringatan Beranda dan baris "Dari tagihan", jadi wajib ada walau sementara.
        Route::view('/invoices', 'placeholder', ['title' => 'Tagihan'])->name('invoices.index');
        Route::view('/invoices/{invoice}', 'placeholder', ['title' => 'Tagihan'])->name('invoices.show');

        // ---- Orang 1: Transaksi ----
        Route::resource('transactions', TransactionController::class)
            ->only(['index', 'store', 'show', 'edit', 'update', 'destroy']);
    });
});
