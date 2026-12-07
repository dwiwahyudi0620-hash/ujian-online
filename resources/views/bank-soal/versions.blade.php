<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Riwayat Soal — v{{ $question->version }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">{{ $question->typeLabel() }} · Status: {{ $question->status === 'active' ? 'Aktif' : 'Diarsipkan' }}</p>
                <p class="text-base font-medium text-gray-900 dark:text-gray-100">{{ Str::limit($question->content, 200) }}</p>
                <a href="{{ route('bank-soal.show', $question) }}" class="text-sm text-indigo-600 hover:underline">← Kembali ke pratinjau</a>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Revisi (jejak audit — v5 §3.4)</h3>
                @forelse ($question->revisions as $rev)
                    <div class="border-b border-gray-200 dark:border-gray-700 py-3 last:border-0">
                        <p class="text-sm text-gray-900 dark:text-gray-100">
                            <strong>v{{ $rev->version_from }} → v{{ $rev->version_to }}</strong> · Kategori: <strong>{{ $rev->category }}</strong>
                            @if ($rev->needs_regrade)
                                <span class="ml-1 px-2 py-0.5 text-xs rounded {{ $rev->regrade_status === 'pending' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200' : 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' }}">Perlu re-grade: {{ $rev->regrade_status }}</span>
                            @endif
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">Alasan: {{ $rev->reason }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Oleh {{ $rev->reviser?->name ?? '—' }} · {{ $rev->created_at?->format('d M Y H:i') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada revisi — soal masih versi awal.</p>
                @endforelse
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Isi versi lama (tersimpan, tidak pernah ditimpa)</h3>
                @forelse ($question->versions as $ver)
                    <details class="border-b border-gray-200 dark:border-gray-700 py-3 last:border-0">
                        <summary class="cursor-pointer text-sm font-medium text-gray-900 dark:text-gray-100">
                            Versi {{ $ver->version }} · {{ $ver->created_at?->format('d M Y H:i') }} · oleh {{ $ver->changer?->name ?? '—' }}
                        </summary>
                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-2">Alasan perubahan: {{ $ver->change_reason ?? '—' }}</p>
                        <p class="text-sm text-gray-900 dark:text-gray-100 mt-2 whitespace-pre-line">{{ $ver->content }}</p>
                        @if ($ver->options)
                            <ul class="mt-2 space-y-1">
                                @foreach ($ver->options as $opt)
                                    <li class="text-sm text-gray-700 dark:text-gray-300">{{ $opt['label'] }}. {{ $opt['content'] }} @if ($opt['is_correct']) <span class="text-green-700 dark:text-green-300 font-semibold">✓</span> @endif</li>
                                @endforeach
                            </ul>
                        @endif
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Bobot {{ number_format($ver->weight, 2) }} · Kesukaran {{ $ver->difficulty ?? '—' }} · Status {{ $ver->status }}</p>
                    </details>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada versi lama tersimpan.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
