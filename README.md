# Ujian Online — SMAN 2 Kota Mojokerto

Sistem ujian online milik sekolah (rancangan v5, patokan ExamTech):
bank soal, mesin ujian dengan timer server, sinkron offline, device binding,
penilaian esai (manual di MVP, dibantu AI di Fase 2), dan monitoring terpadu.
CBT Moodle tetap berjalan sebagai pengaman sampai sistem ini lolos gladi.

## Status

Fondasi minggu 1–2 (v5 §10) — Laravel 12 + Breeze + SQLite + Redis.
Bank soal minggu 3–5 selesai: CRUD 9 jenis soal MVP, pratinjau, impor
Moodle XML & Excel, revisi berversi + penanda re-grade, kategori/tag,
RBAC bank soal.
Mesin ujian minggu 6–8 selesai: penyusun ujian (manual + acak), attempt
& timer server-side, autosave + resume, penilaian otomatis 9 jenis soal,
penilaian esai manual dengan rubrik, re-grade (`exam:regrade` +
tombol Admin), sinkron offline (paket terenkripsi AES + kirim jawaban),
device binding (peringatan + log di web), monitor attempt (pengawas).
Pusat Kendali Ujian minggu 9 selesai: sesi & ruangan + peserta dan
daftar hadir (impor CSV), tiga panel hari-H (ujian, server, perangkat),
monitoring ujian real-time (polling 20 detik), deteksi anomali (pindah
aplikasi, jawaban sangat cepat, pola identik, login ganda — indikasi,
bukan vonis), tindakan proktor (kunci attempt, kirim pesan, catat
kejadian), monitoring server (monitor :8090 + metrik ujian, cuplikan
tiap 30 detik), heartbeat perangkat + peringatan baterai/root/offline.
Yang dipantau hanya status terkait ujian, BUKAN isi HP siswa.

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

Tabel lanjutan minggu 6–8:

- `exam_questions` — kaitan ujian ↔ soal (urutan dasar, bobot, versi soal).
- `question_attempts` — jawaban per soal per attempt (urutan per siswa,
  versi soal saat dikerjakan, jawaban JSON, skor per soal, `answered_at`).
- `exam_packages` — paket soal offline terenkripsi (token, hash paket).
- `offline_answers` — jawaban offline yang masuk lewat sinkronisasi
  (idempotent per soal; status synced/rejected).
- `devices` + `device_bindings` + `device_events` — perangkat siswa,
  pengikatan akun–perangkat, dan log peristiwa perangkat.
- `essay_grades` — penilaian esai guru (skor per kriteria rubrik).

Tabel lanjutan minggu 9 (Pusat Kendali):

- `rooms` + `room_supervisors` — ruangan ujian + Pengawas per ruangan.
- `exam_sessions` + `session_participants` — sesi (ujian + ruangan +
  jadwal + token) + peserta dan daftar hadir.
- `proctor_messages` — pesan proktor ke perangkat siswa.
- `alerts` — peringatan aktif (ujian/server/perangkat; info/waspada/kritis).
- `server_metrics` — cuplikan metrik server tiap ±30 detik.
- `attempts` ditambah `locked_at/locked_by/lock_reason` (kunci proktor);
  `devices` ditambah baterai/jaringan/versi aplikasi/status aplikasi/
  `switch_count`/root/heartbeat; `question_attempts` ditambah `answered_at`.

## Batasan yang jujur (web)

- **Device binding di web bersifat peringatan + log, bukan pemblokiran
  keras.** Browser tidak bisa dikunci seperti aplikasi native: attempt
  dari perangkat tak terikat tetap bisa dimulai, tetapi dicatat sebagai
  peristiwa perangkat dan ditampilkan sebagai peringatan ke siswa dan
  proktor. Pemblokiran keras berlaku di aplikasi Flutter (minggu 10–11).
- **Sinkron offline web** memakai WebCrypto (AES-CBC) — butuh browser
  modern dan konteks aman (HTTPS atau localhost/tailnet). Paket soal
  tidak berisi kunci jawaban; server memverifikasi hash paket dan waktu
  saat jawaban disinkronkan.
- **Kumpul otomatis saat waktu habis** berjalan saat siswa berinteraksi
  (buka/simpan/kumpul) dan lewat perintah `php artisan exam:auto-submit`
  (jalankan berkala lewat cron bila diinginkan).

## Perintah artisan

```bash
php artisan exam:regrade      # Hitung ulang nilai attempt untuk revisi soal yang menunggu re-grade
php artisan exam:auto-submit   # Kumpulkan otomatis attempt yang waktunya sudah habis
php artisan metrics:collect    # Satu cuplikan metrik server + evaluasi ambang (jalankan tiap 30 detik saat ujian)
```

## Batasan Pusat Kendali (jujur)

- **Monitoring real-time memakai polling AJAX 20 detik, bukan WebSocket.**
  Cukup untuk MVP; WebSocket menyusul bila diperlukan.
- **Metrik worker PHP-FPM selalu "tidak tersedia"** karena aplikasi
  berjalan lewat `php artisan serve`, bukan PHP-FPM. Metrik ini baru
  terisi setelah aplikasi dipindah ke PHP-FPM + nginx.
- **Deteksi "pindah aplikasi" di web** memakai `visibilitychange` /
  `blur` browser — mendeteksi tab diminimalkan / jendela kehilangan
  fokus, bukan aplikasi lain di HP. Deteksi yang lebih kuat ada di
  aplikasi Flutter (minggu 10–11).
- **Anomali adalah indikasi, bukan vonis.** Tidak ada nilai yang diubah
  dan tidak ada attempt yang dikunci otomatis oleh deteksi anomali.

## Pengembangan

```bash
composer install
npm install && npm run build   # Node ada di ~/.local/node/bin
php artisan test
```

Repo git lokal di t310; di-push ke GitHub `dwiwahyudi0620-hash/ujian-online`
(commit fondasi `d6cdde3d`, bank soal `52805988`).
