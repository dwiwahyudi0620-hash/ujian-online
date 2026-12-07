<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Impor Soal
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('import_result'))
                @php $res = session('import_result'); @endphp
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-2">Hasil Impor</h3>
                    <p class="text-sm text-gray-700 dark:text-gray-300">Berhasil: <strong>{{ $res['imported'] }}</strong> soal · Dilewati: <strong>{{ $res['skipped'] }}</strong></p>
                    @if (! empty($res['warnings']))
                        <div class="mt-3">
                            <p class="text-sm font-medium text-amber-700 dark:text-amber-300">Peringatan:</p>
                            <ul class="list-disc list-inside text-sm text-amber-700 dark:text-amber-300 space-y-1">
                                @foreach (array_slice($res['warnings'], 0, 10) as $w)
                                    <li>{{ $w }}</li>
                                @endforeach
                                @if (count($res['warnings']) > 10)
                                    <li>... dan {{ count($res['warnings']) - 10 }} peringatan lain.</li>
                                @endif
                            </ul>
                        </div>
                    @endif
                    @if (! empty($res['errors']))
                        <div class="mt-3">
                            <p class="text-sm font-medium text-red-700 dark:text-red-300">Kesalahan:</p>
                            <ul class="list-disc list-inside text-sm text-red-700 dark:text-red-300 space-y-1">
                                @foreach (array_slice($res['errors'], 0, 10) as $e)
                                    <li>{{ $e }}</li>
                                @endforeach
                                @if (count($res['errors']) > 10)
                                    <li>... dan {{ count($res['errors']) - 10 }} kesalahan lain.</li>
                                @endif
                            </ul>
                        </div>
                    @endif
                    <a href="{{ route('bank-soal.index') }}" class="inline-block mt-3 text-sm text-indigo-600 hover:underline">Lihat Bank Soal →</a>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100">Impor Moodle XML</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Mendukung multichoice, true/false, matching, shortanswer, numerical, dan essay. Kunci dibaca dari <code>fraction</code>. Berkas <code>&lt;file&gt;</code> base64 tidak disimpan — gambar soal adalah pengembangan lanjutan; berkas di atas 1 MB dicatat sebagai peringatan.</p>
                <form method="POST" action="{{ route('bank-soal.import.moodle') }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="file" name="xml_file" accept=".xml" required class="text-sm text-gray-700 dark:text-gray-300">
                    <x-primary-button>Impor XML</x-primary-button>
                </form>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100">Impor Excel (.xlsx)</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Pakai template resmi agar kolom terbaca benar. Format Kunci &amp; Data Tambahan per jenis dijelaskan di sheet "Petunjuk" template.</p>
                <div class="mt-3">
                    <a href="{{ route('bank-soal.template.excel') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">
                        Unduh Template Excel
                    </a>
                </div>
                <form method="POST" action="{{ route('bank-soal.import.excel') }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="file" name="excel_file" accept=".xlsx" required class="text-sm text-gray-700 dark:text-gray-300">
                    <x-primary-button>Impor Excel</x-primary-button>
                </form>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <a href="{{ route('bank-soal.index') }}" class="text-sm text-gray-600 dark:text-gray-300 hover:underline">← Kembali ke Bank Soal</a>
            </div>
        </div>
    </div>
</x-app-layout>
