<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Ringkasan Bank Soal
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <p class="text-sm text-gray-500 dark:text-gray-400">Ringkasan ini hanya berisi angka — tanpa isi soal maupun kunci jawaban.</p>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Soal</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $total }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Diarsipkan</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $archived }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Revisi Perlu Re-grade</p>
                    <p class="text-2xl font-bold {{ $pendingRegrade > 0 ? 'text-amber-600' : 'text-gray-900 dark:text-gray-100' }}">{{ $pendingRegrade }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Per Jenis Soal</h3>
                <table class="min-w-full text-sm">
                    @forelse ($byType as $type => $count)
                        <tr class="border-b border-gray-100 dark:border-gray-700">
                            <td class="py-2 text-gray-900 dark:text-gray-100">{{ \App\Models\Question::TYPE_LABELS[$type] ?? $type }}</td>
                            <td class="py-2 text-right font-semibold text-gray-900 dark:text-gray-100">{{ $count }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-500">Belum ada soal.</td></tr>
                    @endforelse
                </table>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Per Tingkat Kesukaran</h3>
                <table class="min-w-full text-sm">
                    @forelse ($byDifficulty as $level => $count)
                        <tr class="border-b border-gray-100 dark:border-gray-700">
                            <td class="py-2 text-gray-900 dark:text-gray-100">{{ ucfirst($level) }}</td>
                            <td class="py-2 text-right font-semibold text-gray-900 dark:text-gray-100">{{ $count }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-500">Belum ada tingkat kesukaran yang diisi.</td></tr>
                    @endforelse
                </table>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Per Kategori</h3>
                <table class="min-w-full text-sm">
                    @forelse ($byCategory as $cat)
                        <tr class="border-b border-gray-100 dark:border-gray-700">
                            <td class="py-2 text-gray-900 dark:text-gray-100">{{ $cat->displayName() }}</td>
                            <td class="py-2 text-right font-semibold text-gray-900 dark:text-gray-100">{{ $cat->questions_count }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-500">Belum ada kategori.</td></tr>
                    @endforelse
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
