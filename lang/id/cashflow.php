<?php

// Teks Arus Kas. Figma: Desktop — Arus Kas, HP — Arus Kas, 03-ArusKas/PilihTanggal.
return [
    'title' => 'Arus Kas',
    'subtitle' => 'Dari mana uang datang, ke mana uang pergi.',
    'updated' => 'Terakhir diperbarui: :datetime',
    'updated_none' => 'Terakhir diperbarui: belum ada',

    'period_label' => 'Periode',
    'week' => 'Minggu ini',
    'month' => 'Bulan ini',
    'custom' => 'Pilih tanggal',
    'custom_short' => 'Pilih',

    // Popup Pilih tanggal
    'range_title' => 'Pilih tanggal',
    'range_subtitle' => 'Lihat arus kas untuk rentang tertentu.',
    'start_date' => 'Dari tanggal',
    'end_date' => 'Sampai tanggal',
    'apply' => 'Terapkan',
    'cancel' => 'Batal',
    'close' => 'Tutup',
    'date_required' => 'Isi tanggal dengan benar.',
    'date_between' => 'Tanggal harus antara :start dan hari ini.',
    'end_future' => 'Tanggal harus antara :start dan hari ini.',
    'range_reversed' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',

    // Ringkasan
    'opening' => 'Saldo awal',
    'income' => 'Uang masuk',
    'income_hint' => 'semua uang masuk',
    'expense' => 'Uang keluar',
    'expense_hint' => 'dari :count kategori',
    'closing' => 'Saldo akhir',
    'opening_on' => 'Saldo awal · :date',
    'closing_on' => 'Saldo akhir · :date',
    'calculated_from' => 'Dihitung mulai :date.',
    'before_start' => 'Periode ini seluruhnya sebelum tanggal mulai catat (:date), jadi belum ada angka.',
    'surplus' => 'Surplus kas',
    'deficit' => 'Defisit kas',
    'even' => 'Seimbang',
    'surplus_text' => ':amount — uang masuk lebih besar dari uang keluar.',
    'deficit_text' => ':amount — uang keluar lebih besar dari uang masuk.',
    'even_text' => ':amount — uang masuk sama dengan uang keluar.',
    'not_profit' => 'Ini selisih kas, bukan laba usaha.',

    // Ringkasan ponsel
    'short_out' => 'Keluar',
    'short_in' => 'Masuk',
    'short_net' => 'Selisih',
    'footnote' => 'Ini selisih kas, bukan laba usaha. Pembanding: :range.',

    // Donat
    'expense_chart_title' => 'Pengeluaran',
    'expense_total_label' => 'keluar · :period',
    'no_expense' => 'Belum ada pengeluaran pada periode ini.',

    // Per kategori
    'by_category' => 'Per kategori',
    'by_category_mobile' => 'Pengeluaran per kategori',
    'compare_range' => ':current dibanding :previous',
    'compared_to' => 'dibanding :range',
    'share_label' => ':percent% dari total',
    'previous_label' => 'Pembanding: :amount',
    'change' => [
        'up' => 'naik :percent%',
        'down' => 'turun :percent%',
        'flat' => 'tetap',
        'new_expense' => 'Pengeluaran baru',
        'insufficient_data' => 'Data pembanding belum cukup',
    ],
    'change_from' => ':change dari :amount',
    'view_transactions' => 'Lihat transaksi :category',

    // Grafik per minggu
    'weekly_title' => 'Per minggu',
    'chart_title_daily' => 'Per hari',
    'chart_title_weekly' => 'Per minggu',
    'chart_title_monthly' => 'Per bulan',
    'week_n' => 'Minggu :n',
    'legend_in' => 'Masuk',
    'legend_out' => 'Keluar',
];
