<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Ujian Online — SMAN 2 Kota Mojokerto</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-100 dark:bg-gray-900 text-gray-900 dark:text-gray-100">
        <div class="min-h-screen flex flex-col items-center justify-center px-4">
            <div class="w-full max-w-xl text-center">
                <h1 class="text-3xl font-bold">Ujian Online</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">SMAN 2 Kota Mojokerto</p>
                <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                    Sistem ujian online milik sekolah: bank soal, mesin ujian dengan timer
                    server, sinkron offline, device binding, dan monitoring terpadu.
                    CBT Moodle tetap berjalan sebagai pengaman sampai sistem ini lolos gladi.
                </p>
                <div class="mt-8 flex items-center justify-center gap-4">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="px-5 py-2 rounded-md bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Dasbor</a>
                    @else
                        <a href="{{ route('login') }}" class="px-5 py-2 rounded-md bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Masuk</a>
                    @endauth
                </div>
                <p class="mt-8 text-xs text-gray-500 dark:text-gray-500">
                    Fondasi minggu 1–2 (v5) — Laravel 12 &middot; Pendaftaran akun hanya oleh administrator.
                </p>
            </div>
        </div>
    </body>
</html>
