<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Ujian Offline — {{ $exam->title }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Mode offline memakai paket soal yang sudah diunduh sebelum ujian. Jawaban disimpan terenkripsi di
                    perangkat ini dan dikirim otomatis saat koneksi kembali. Paket tidak berisi kunci jawaban.
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" id="btn-download" class="px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Unduh Paket Soal</button>
                    <button type="button" id="btn-open" class="px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700">Buka Paket &amp; Mulai Offline</button>
                    <button type="button" id="btn-sync" class="px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">Kirim Jawaban (Sinkron)</button>
                    <a href="{{ route('take.index') }}" class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300 hover:underline">← Kembali</a>
                </div>
                <p id="offline-status" class="mt-3 text-sm text-gray-600 dark:text-gray-300">Belum ada paket. Unduh paket saat masih online.</p>
            </div>

            <div id="offline-exam" class="hidden space-y-6">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4 flex items-center justify-between">
                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Sisa waktu: <span id="offline-timer" class="font-mono">--:--:--</span></span>
                    <span id="offline-save-status" class="text-xs text-gray-500 dark:text-gray-400"></span>
                </div>
                <div id="offline-questions" class="space-y-6"></div>
                <div class="flex gap-3">
                    <button type="button" id="btn-submit-offline" class="px-6 py-3 bg-green-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:bg-green-700">Kumpulkan (Sinkron + Submit)</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.OFFLINE = {
            examId: {{ $exam->id }},
            examTitle: @json($exam->title),
            downloadUrl: @json(route('take.package', $exam)),
            syncUrl: @json(route('take.sync', $exam)),
            fingerprint: @json($fingerprint),
            csrf: @json(csrf_token()),
        };
    </script>
    <script src="{{ asset('js/offline-exam.js') }}"></script>
</x-app-layout>
