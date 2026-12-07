<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Fondasi minggu 1–2 (v5 §10): hanya akun awal. TIDAK ada data soal
     * sungguhan — bank soal dibangun minggu 3–5.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
        ]);
    }
}
