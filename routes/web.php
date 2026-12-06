<?php

use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Parameter {transaction} hanya angka.
Route::pattern('transaction', '[0-9]+');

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
        // ---- Orang 2: ganti Route::view ini dengan controller masing-masing ----
        Route::view('/dashboard', 'placeholder', ['title' => 'Beranda'])->name('dashboard.index');
        Route::view('/cashflow', 'placeholder', ['title' => 'Arus Kas'])->name('cashflow.index');

        // ---- Orang 3: ganti dengan InvoiceController + route pembayaran (dokumen 11.6) ----
        Route::view('/invoices', 'placeholder', ['title' => 'Tagihan'])->name('invoices.index');

        // ---- Orang 1: Transaksi ----
        Route::resource('transactions', TransactionController::class)
            ->only(['index', 'store', 'show', 'edit', 'update', 'destroy']);
    });
});
