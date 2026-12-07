<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Dasbor') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <p class="text-lg font-semibold">Selamat datang, {{ Auth::user()->name }}.</p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        Peran Anda: <span class="font-mono font-semibold">{{ Auth::user()->role }}</span>
                        &middot; Status akun: {{ Auth::user()->is_active ? 'Aktif' : 'Nonaktif' }}
                    </p>
                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                        Aplikasi Ujian Online — SMAN 2 Kota Mojokerto. Fondasi minggu 1–2
                        (v5): autentikasi &amp; peran, struktur rubrik &amp; antrean penilaian,
                        dan model inti (ujian, soal, attempt). Bank soal selesai di minggu 3–5
                        (v5): CRUD 9 jenis soal, pratinjau, impor Moodle XML &amp; Excel,
                        dan revisi soal terpakai dengan versi tersimpan. Mesin ujian selesai
                        di minggu 6–8 (v5): penyusun ujian, attempt &amp; timer server-side,
                        autosave, penilaian otomatis + esai, sinkron offline, dan device binding.
                        Pusat Kendali Ujian selesai di minggu 9 (v5): sesi &amp; ruangan,
                        monitoring ujian real-time, monitoring server, dan monitoring perangkat.
                    </p>
                    @if (in_array(Auth::user()->role, ['super_admin', 'admin', 'guru'], true))
                        <p class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('bank-soal.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Buka Bank Soal →</a>
                            <a href="{{ route('exams.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Susun Ujian →</a>
                            <a href="{{ route('grading.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Nilai Esai →</a>
                            <a href="{{ route('command-center.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Pusat Kendali →</a>
                        </p>
                    @elseif (Auth::user()->role === 'kepsek')
                        <p class="mt-4">
                            <a href="{{ route('bank-soal.summary') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Ringkasan Bank Soal →</a>
                        </p>
                    @elseif (Auth::user()->role === 'siswa')
                        <p class="mt-4">
                            <a href="{{ route('take.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Ujian Saya →</a>
                        </p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Pengguna</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ \App\Models\User::count() }}</p>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Ujian</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ \App\Models\Exam::count() }}</p>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Soal</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ \App\Models\Question::count() }}</p>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Attempt</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ \App\Models\Attempt::count() }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
