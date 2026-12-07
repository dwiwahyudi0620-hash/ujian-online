<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Sesi Ujian
            </h2>
            <a href="{{ route('sessions.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">+ Buat Sesi</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                    @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Sesi</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Ujian</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Ruangan</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Jadwal</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Token</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Peserta</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($sessions as $session)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $session->name }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $session->exam?->title ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $session->room?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 text-xs">
                                    {{ $session->starts_at?->format('d M Y H:i') ?? '—' }}<br>
                                    s.d. {{ $session->ends_at?->format('d M Y H:i') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 font-mono text-gray-700 dark:text-gray-300">{{ $session->token ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $session->participants_count }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs rounded
                                        {{ $session->status === 'active' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : '' }}
                                        {{ $session->status === 'draft' ? 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200' : '' }}
                                        {{ $session->status === 'closed' ? 'bg-amber-100 dark:bg-amber-900 text-amber-800 dark:text-amber-200' : '' }}">
                                        {{ ucfirst($session->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('sessions.show', $session) }}" class="text-indigo-600 hover:underline">Kelola</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Belum ada sesi. Klik "Buat Sesi" untuk membuat sesi pertama.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $sessions->links() }}
        </div>
    </div>
</x-app-layout>
