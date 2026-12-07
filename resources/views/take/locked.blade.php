<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Ujian Dikunci Proktor
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-red-800 dark:text-red-200">Attempt Anda dikunci oleh proktor.</h3>
                <p class="mt-2 text-sm text-red-700 dark:text-red-300">
                    Alasan: {{ $attempt->lock_reason ?? '—' }}<br>
                    Dikunci oleh: {{ $attempt->locker?->name ?? 'proktor' }} pada {{ $attempt->locked_at?->format('d M Y H:i') ?? '—' }}.
                </p>
                <p class="mt-2 text-sm text-red-700 dark:text-red-300">
                    Anda tidak dapat melanjutkan ujian sampai proktor membuka kembali attempt ini.
                    Silakan hubungi proktor di ruangan Anda.
                </p>
            </div>

            @if ($messages->isNotEmpty())
                <div class="mt-6 bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Pesan Proktor</h3>
                    @foreach ($messages as $m)
                        <p class="text-sm text-gray-700 dark:text-gray-300 py-1 border-b border-gray-100 dark:border-gray-700 last:border-0">
                            <span class="font-mono text-xs">{{ $m->created_at->format('H:i:s') }}</span> · {{ $m->sender?->name ?? 'Proktor' }}: {{ $m->message }}
                        </p>
                    @endforeach
                </div>
            @endif

            <div class="mt-6">
                <a href="{{ route('take.index') }}" class="px-4 py-2 bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-800 rounded-md text-sm font-semibold">Kembali ke Daftar Ujian</a>
            </div>
        </div>
    </div>
</x-app-layout>
