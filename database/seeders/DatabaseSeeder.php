<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Fondasi minggu 1–2 (v5 §10): akun awal. Minggu 3–5: 9 soal contoh
     * (satu per jenis MVP) untuk menguji bank soal — BUKAN soal ASAS asli.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            QuestionSeeder::class,
        ]);
    }
}
