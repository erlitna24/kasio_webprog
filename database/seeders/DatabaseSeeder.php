<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        // Orang 2 menambahkan DemoDataSeeder (dokumen bagian 13) di sini.
    }
}
