<?php

namespace App\Support;

class CategoryStyle
{
    public const MAP = [
        // Uang keluar
        'raw_materials' => ['icon' => 'basket', 'color' => '#e0864a', 'track' => '#fbeee6'],
        'salaries' => ['icon' => 'users', 'color' => '#2f8f9d', 'track' => '#e2eff1'],
        'rent' => ['icon' => 'store', 'color' => '#7c6fbf', 'track' => '#edebf6'],
        'utilities' => ['icon' => 'bolt', 'color' => '#d9a82e', 'track' => '#faf3e2'],
        'other_expenses' => ['icon' => 'box', 'color' => '#a3a3a0', 'track' => '#f2f2f2'],
        // Uang masuk
        'sales' => ['icon' => 'tag', 'color' => '#1f8a4c', 'track' => '#e6f2ea'],
        'capital_in' => ['icon' => 'wallet', 'color' => '#3b7dd8', 'track' => '#e8f0fb'],
        'other_income' => ['icon' => 'in', 'color' => '#5e9e3a', 'track' => '#edf5e8'],
        'invoice_payment' => ['icon' => 'file', 'color' => '#106070', 'track' => '#e3eff1'],
    ];

    public const FALLBACK = ['icon' => 'tag', 'color' => '#a3a3a0', 'track' => '#f2f2f2'];

    public static function for(?string $code): array
    {
        return self::MAP[$code] ?? self::FALLBACK;
    }
}
