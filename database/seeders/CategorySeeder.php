<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/** Master kategori (dokumen 4.2 dan 10.4.4). Aman dijalankan ulang: kuncinya `code`. */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['code' => 'sales', 'name' => 'Penjualan', 'type' => 'in'],
            ['code' => 'capital_in', 'name' => 'Modal masuk', 'type' => 'in'],
            ['code' => 'other_income', 'name' => 'Pemasukan lainnya', 'type' => 'in'],
            ['code' => 'invoice_payment', 'name' => 'Bayaran tagihan', 'type' => 'in'],
            ['code' => 'raw_materials', 'name' => 'Bahan baku', 'type' => 'out'],
            ['code' => 'salaries', 'name' => 'Gaji karyawan', 'type' => 'out'],
            ['code' => 'rent', 'name' => 'Sewa tempat', 'type' => 'out'],
            ['code' => 'utilities', 'name' => 'Listrik & air', 'type' => 'out'],
            ['code' => 'other_expenses', 'name' => 'Lainnya', 'type' => 'out'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['code' => $category['code']],
                ['name' => $category['name'], 'type' => $category['type']]
            );
        }
    }
}
