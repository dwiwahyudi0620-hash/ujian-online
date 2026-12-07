# Ujian Online — SMAN 2 Kota Mojokerto

Sistem ujian online milik sekolah (rancangan v5, patokan ExamTech):
bank soal, mesin ujian dengan timer server, sinkron offline, device binding,
penilaian esai (manual di MVP, dibantu AI di Fase 2), dan monitoring terpadu.
CBT Moodle tetap berjalan sebagai pengaman sampai sistem ini lolos gladi.

## Status

Fondasi minggu 1–2 (v5 §10) — Laravel 12 + Breeze + SQLite + Redis.
Bank soal (minggu 3–5) dan mesin ujian (minggu 6–8) belum dibangun.

## Menjalankan (server t310)

```bash
cd /home/asistenmuse/ujian-online
php artisan serve --host=0.0.0.0 --port=8833
```

Jalankan dengan `setsid nohup` agar tetap hidup setelah terminal ditutup
(tidak tahan reboot — systemd menyusul):

```bash
setsid nohup php artisan serve --host=0.0.0.0 --port=8833 > storage/logs/serve-8833.log 2>&1 < /dev/null &
```

URL: `http://100.104.134.77:8833` (tailnet t310).

## Konfigurasi

- Database tahap fondasi: **SQLite** (`database/database.sqlite`).
  MariaDB dipakai saat uji beban (lihat `.env.example` — blok MariaDB
  sudah disiapkan, tinggal isi dan ganti `DB_CONNECTION`). Pembuatan
  database MariaDB butuh akses root MySQL.
- Cache & antrean: **Redis** (berjalan di t310, tanpa kata sandi, bind lokal).
  `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`. Sesi masih memakai
  database pada tahap fondasi; pindah ke Redis sebelum uji beban.
- Pendaftaran publik **dimatikan**; akun dibuat oleh Super Admin/Admin.
  Akun nonaktif tidak bisa login.

## Akun awal (seeder)

```bash
php artisan migrate --force
php artisan db:seed --force
```

- Super Admin: `dwiwahyudi0620@gmail.com` — kata sandi sementara dibuat acak
  dan ditampilkan sekali saat seed; **segera ganti lewat Profile** setelah
  login pertama.
- Akun contoh (demo, hapus sebelum produksi): `guru@example.com` (guru)
  dan `siswa@example.com` (siswa), kata sandi `password`.

## Peran (v5 §3.5)

super_admin, admin, guru, pengawas, teknisi, kepsek, siswa.
Kolom `users.role` + `users.is_active`; perubahan peran dicatat di audit
log (menyusul bersama modul audit).

## Struktur fondasi

- `exams` — kerangka ujian (judul, mapel, durasi, jadwal, token, status).
- `questions` — kerangka soal, kolom `type` (14 jenis v5 §3.1),
  `payload` JSON, `answer_key` JSON, `version` (revisi soal §3.4).
- `question_options` — opsi jawaban PG / PG kompleks / B-S.
- `attempts` — keikutsertaan siswa (timer server, device_token, IP, skor).
- `rubrics` + `rubric_criteria` — rubrik esai (kriteria, bobot, skor maks,
  deskriptor per level).
- `grading_queue` — antrean penilaian esai (status, payload jawaban,
  `ai_result` nullable — diisi model AI di Fase 2).

Tabel lanjutan (devices, exam_packages, offline_answers, device_bindings,
dsb. — v5 Tabel 10) menyusul di minggu 6–9.

## Pengembangan

```bash
composer install
npm install && npm run build   # Node ada di ~/.local/node/bin
php artisan test
```

Repo git lokal di t310; belum di-push ke GitHub (repo belum dibuat).
