<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Akun awal fondasi (v5 §3.5): satu Super Admin untuk pemilik sistem,
     * satu guru contoh, dan satu siswa contoh. TIDAK ada data soal sungguhan.
     *
     * Kata sandi sementara Super Admin dibuat acak di sini dan HANYA
     * ditampilkan sekali di output perintah seed — TIDAK ditulis di berkas
     * mana pun. Segera ganti lewat Profile setelah login pertama.
     * Akun contoh memakai kata sandi demo standar 'password' dan WAJIB
     * dihapus/diganti sebelum dipakai produksi.
     */
    public function run(): void
    {
        // Super Admin — pemilik sistem (Dwi Wahyudi).
        // Kata sandi dibuat acak dan ditampilkan SEKALI di output seed ini
        // (tidak tersimpan di berkas mana pun); segera ganti lewat Profile.
        $tempPassword = Str::random(12);

        $superAdmin = User::firstOrCreate(
            ['email' => 'dwiwahyudi0620@gmail.com'],
            [
                'name' => 'Dwi Wahyudi',
                'password' => Hash::make($tempPassword),
                'role' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if ($superAdmin->wasRecentlyCreated) {
            $this->command->info('Super Admin dibuat: dwiwahyudi0620@gmail.com');
            $this->command->info("Kata sandi sementara Super Admin: {$tempPassword}");
            $this->command->warn('Ganti kata sandi lewat Profile segera setelah login pertama.');
        } else {
            $this->command->info('Super Admin sudah ada: dwiwahyudi0620@gmail.com (kata sandi tidak diubah).');
        }

        // Guru contoh (akun demo — hapus sebelum produksi).
        User::firstOrCreate(
            ['email' => 'guru@example.com'],
            [
                'name' => 'Guru Contoh',
                'password' => Hash::make('password'),
                'role' => 'guru',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Siswa contoh (akun demo — hapus sebelum produksi).
        User::firstOrCreate(
            ['email' => 'siswa@example.com'],
            [
                'name' => 'Siswa Contoh',
                'password' => Hash::make('password'),
                'role' => 'siswa',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('Akun contoh dibuat: guru@example.com (guru), siswa@example.com (siswa).');
    }
}
