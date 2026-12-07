<?php

// Teks Beranda + bagian bersama (status kecukupan, kategori) dengan Arus Kas.
return [
    'title' => 'Beranda',
    'greeting' => 'Halo, :name',
    'updated' => 'Terakhir diperbarui: :datetime',
    'updated_none' => 'Terakhir diperbarui: belum ada',
    'record_cta' => 'Catat transaksi',
    'invalid_month' => 'Bulan tidak valid. Menampilkan bulan ini.',
    'settings_saved' => 'Batas peringatan tersimpan.',

    'balance_title' => 'Saldo kas saat ini',
    'month_label' => 'Bulan',
    'money_in' => 'Uang masuk',
    'money_out' => 'Uang keluar',
    'calculated_from' => 'Dihitung mulai :date',
    'before_start' => 'Bulan ini seluruhnya sebelum tanggal mulai catat (:date), jadi belum ada angka.',

    'coverage_title' => 'Kecukupan kas',
    'status' => [
        'safe' => 'Aman',
        'warning' => 'Waspada',
        'critical' => 'Kritis',
        'insufficient_data' => 'Data belum cukup',
        'no_expenses' => 'Belum bisa dihitung',
    ],
    'days_approx' => '± :days hari',
    // Kalimat status kecukupan (7.3). :days sudah berupa label siap tampil.
    'coverage' => [
        'safe' => 'Kas cukup untuk sekitar :days hari pengeluaran tanpa tambahan uang masuk.',
        'warning' => 'Kas cukup sekitar :days hari. Pertimbangkan belanja dengan hati-hati.',
        'critical' => 'Kas hanya cukup sekitar :days hari. Dahulukan pengeluaran yang penting.',
        'critical_zero' => 'Saldo kas habis atau negatif. Periksa catatan dan pengeluaran.',
        'insufficient' => 'Catatan belum mencakup 30 hari, jadi perkiraan belum bisa dihitung.',
        'no_expenses' => 'Belum ada pengeluaran dalam 30 hari terakhir.',
    ],
    'average_note' => 'Rata-rata uang keluar 30 hari terakhir :amount per hari.',
    'scale_critical' => 'Kritis < :days hari',
    'scale_warning' => 'Waspada',
    'scale_safe' => 'Aman > :days hari',
    'adjust_limits' => 'Atur batas',

    'outstanding_title' => 'Tagihan belum lunas',
    'outstanding_overdue' => 'Di antaranya telat :amount',
    'outstanding_none' => 'Tidak ada tagihan yang belum lunas.',
    'outstanding_link' => 'Lihat tagihan',

    'alerts_title' => 'Perlu dicek',
    'alerts_count' => ':count peringatan',
    'alerts_empty' => 'Tidak ada peringatan saat ini.',

    'categories_title' => 'Pengeluaran per kategori',
    'categories_link' => 'Lihat arus kas',
    'categories_empty' => 'Belum ada pengeluaran pada periode ini.',
    'compared_to' => 'Dibanding :range',
    'share_of_total' => ':percent% dari total',
    'change' => [
        'up' => 'naik :percent%',
        'down' => 'turun :percent%',
        'flat' => 'tetap',
        'new_expense' => 'Pengeluaran baru',
        'insufficient_data' => 'Data pembanding belum cukup',
    ],

    'recent_title' => 'Transaksi terakhir',
    'view_all' => 'Lihat semua',
    'recent_empty' => 'Belum ada transaksi.',
    'first_transaction' => 'Catat transaksi pertama',
    'from_invoice' => 'Dari tagihan',

    // Modal Atur batas (6.4)
    'settings' => [
        'title' => 'Atur batas peringatan',
        'threshold' => 'Kenaikan pengeluaran lebih dari (%)',
        'critical_days' => 'Kritis jika kas cukup kurang dari (hari)',
        'safe_days' => 'Aman jika kas cukup lebih dari (hari)',
        'help' => 'Di antara keduanya berstatus Waspada.',
        'safe_gt' => 'Batas Aman harus lebih besar dari batas Kritis.',
        'save' => 'Simpan',
        'cancel' => 'Batal',
        'close' => 'Tutup',
        'saving' => 'Menyimpan…',
    ],
];
