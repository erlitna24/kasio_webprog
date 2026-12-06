<?php

/*
 * Hanya aturan yang dipakai aplikasi. Aturan lain otomatis jatuh ke bahasa Inggris (fallback).
 */
return [
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'email' => 'Format :attribute tidak valid.',
    'confirmed' => 'Ulangi kata sandi harus sama dengan kata sandi.',
    'unique' => ':Attribute sudah terdaftar.',
    'date_format' => 'Format :attribute tidak valid.',
    'before_or_equal' => ':Attribute tidak boleh setelah :date.',
    'after_or_equal' => ':Attribute tidak boleh sebelum :date.',
    'in' => ':Attribute tidak valid.',
    'exists' => ':Attribute tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'regex' => 'Format :attribute tidak valid.',
    'uuid' => ':Attribute tidak valid.',
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
    ],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'kata sandi',
        'password_confirmation' => 'ulangi kata sandi',
        'business_name' => 'nama usaha',
        'opening_balance' => 'saldo kas awal',
        'opening_balance_date' => 'tanggal mulai catat',
        'type' => 'jenis',
        'amount' => 'jumlah',
        'transaction_date' => 'tanggal',
        'category_id' => 'kategori',
        'description' => 'keterangan',
    ],
];
