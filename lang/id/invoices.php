<?php

/* Teks modul Tagihan (dokumen 6.7, Figma 04-Tagihan). */
return [
    'title' => 'Tagihan',
    'subtitle' => 'Pelanggan yang bayar tempo, uang muka, atau cicilan.',
    'new' => 'Tagihan baru',

    'summary' => [
        'outstanding' => 'Belum lunas',
        'overdue' => 'Telat bayar',
        'overdue_meta' => ':count tagihan · perlu ditagih',
        'not_due' => 'Belum jatuh tempo',
        'count' => ':count tagihan',
        'paid_month' => 'Lunas bulan ini',
        'paid_month_meta' => ':count tagihan sudah lunas',
    ],

    'tabs' => [
        'label' => 'Saring status tagihan',
        'open' => 'Belum lunas',
        'overdue' => 'Telat',
        'paid' => 'Lunas',
    ],

    'card' => [
        'remaining_of' => 'sisa dari :total',
        'paid' => 'Dibayar :amount',
        'record_payment' => 'Catat pembayaran',
        'detail' => 'Detail',
        'progress' => ':percent% terbayar',
    ],

    'due' => [
        'overdue' => 'Telat :days hari · jatuh tempo :date',
        'today' => 'Jatuh tempo hari ini · :date',
        'soon' => 'Jatuh tempo :days hari lagi · :date',
        'later' => 'Jatuh tempo :date',
        'no_due' => 'Tanpa jatuh tempo',
        'paid' => 'Lunas :date',
    ],

    'tag' => [
        'overdue' => 'Telat :days hari',
        'today' => 'Jatuh tempo hari ini',
        'soon' => ':days hari lagi',
        'later' => 'Belum jatuh tempo',
        'no_due' => 'Tanpa jatuh tempo',
        'paid' => 'Lunas',
    ],

    'paid_list' => [
        'title' => 'Lunas bulan ini',
        'count' => ':count tagihan',
        'paid_on' => 'Lunas :date',
    ],

    'how' => [
        'title' => 'Cara kerjanya',
        'step1' => 'Catat tagihan saat pelanggan pesan dengan tempo, uang muka, atau cicilan.',
        'step2' => 'Setiap bayaran otomatis tercatat di Transaksi sebagai uang masuk.',
        'step3' => 'Kalau sisanya Rp0, tagihan pindah ke Lunas.',
    ],

    'empty' => [
        'title' => 'Belum ada tagihan',
        'text' => 'Buat tagihan untuk pelanggan yang bayar tempo, uang muka, atau cicilan.',
        'open' => 'Semua tagihan sudah lunas.',
        'overdue' => 'Tidak ada tagihan telat.',
        'paid' => 'Belum ada tagihan yang lunas.',
    ],

    'form' => [
        'title' => 'Tagihan baru',
        'subtitle' => 'Nomor tagihan dibuat otomatis.',
        'customer_name' => 'Nama pelanggan',
        'customer_phone' => 'Nomor telepon',
        'invoice_date' => 'Tanggal tagihan',
        'due_date' => 'Jatuh tempo',
        'due_help' => 'Boleh kosong.',
        'total_amount' => 'Nilai tagihan',
        'description' => 'Keterangan',
        'down_payment_section' => 'Uang muka (opsional)',
        'down_payment' => 'Uang muka',
        'down_payment_help' => 'Uang muka langsung tercatat sebagai uang masuk.',
        'received_date' => 'Tanggal diterima',
        'old_invoice_note' => 'Punya tagihan lama yang belum lunas? Pakai tanggal mulai catat atau setelahnya, lalu isi nilai sebesar sisanya.',
        'submit' => 'Simpan tagihan',
    ],

    'detail' => [
        'total' => 'Nilai',
        'paid' => 'Sudah dibayar',
        'remaining' => 'Sisa',
        'invoice_date' => 'Tanggal tagihan',
        'due_date' => 'Jatuh tempo',
        'description' => 'Keterangan',
        'history' => 'Riwayat pembayaran',
        'no_payments' => 'Belum ada pembayaran.',
        'delete_payment' => 'Hapus',
        'delete_invoice' => 'Hapus tagihan',
        'due_on' => 'Jatuh tempo :date',
    ],

    'payment' => [
        'title' => 'Catat pembayaran',
        'remaining' => 'Sisa tagihan',
        'amount' => 'Jumlah',
        'date' => 'Tanggal diterima',
        'note' => 'Catatan',
        'note_help' => 'Boleh dikosongkan.',
        'note_placeholder' => 'Misalnya Cicilan ke-2',
        'submit' => 'Simpan pembayaran',
    ],

    'delete_payment' => [
        'title' => 'Hapus pembayaran :amount?',
        'text' => 'Uang masuk terkait ikut dihapus dan sisa tagihan bertambah.',
        'invoice' => 'Tagihan',
        'date' => 'Tanggal',
        'note' => 'Catatan',
        'submit' => 'Hapus pembayaran',
    ],

    'delete' => [
        'title' => 'Hapus tagihan ini?',
        'text' => 'Tindakan tidak bisa dibatalkan.',
        'customer' => 'Pelanggan',
        'total' => 'Nilai',
        'submit' => 'Hapus tagihan',
    ],

    'delete_refused' => [
        'title' => 'Tagihan belum bisa dihapus',
        'text' => 'Hapus semua pembayaran terlebih dahulu. Menghapus pembayaran akan mengurangi saldo kas.',
        'ok' => 'Mengerti',
    ],

    'flash' => [
        'invoice_saved' => 'Tagihan tersimpan.',
        'payment_saved' => 'Pembayaran tersimpan dan tercatat sebagai uang masuk.',
    ],

    'validation' => [
        'due_before_invoice' => 'Jatuh tempo tidak boleh sebelum tanggal tagihan.',
        'phone_invalid' => 'Nomor telepon hanya boleh berisi angka, spasi, +, dan -.',
        'down_payment_date_required' => 'Isi tanggal uang muka diterima.',
    ],

    'down_payment_note' => 'Uang muka',

    'attributes' => [
        'customer_name' => 'nama pelanggan',
        'customer_phone' => 'nomor telepon',
        'invoice_date' => 'tanggal tagihan',
        'due_date' => 'jatuh tempo',
        'total_amount' => 'nilai tagihan',
        'description' => 'keterangan',
        'initial_payment_amount' => 'uang muka',
        'initial_payment_date' => 'tanggal diterima',
        'amount' => 'jumlah',
        'payment_date' => 'tanggal diterima',
        'note' => 'catatan',
    ],
];
