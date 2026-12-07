<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Bank Soal') }}
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('bank-soal.import') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50 dark:hover:bg-gray-600">
                    Impor Soal
                </a>
                <a href="{{ route('bank-soal.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">
                    + Buat Soal
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Soal</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $counts['total'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Aktif</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $counts['active'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Diarsipkan</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $counts['archived'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Perlu Re-grade</p>
                    <p class="text-2xl font-bold {{ $counts['need_regrade'] > 0 ? 'text-amber-600' : 'text-gray-900 dark:text-gray-100' }}">{{ $counts['need_regrade'] }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="{{ route('bank-soal.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3">
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari teks soal..." class="md:col-span-2 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                    <select name="type" class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Semua Jenis</option>
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="category_id" class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(($filters['category_id'] ?? '') == $cat->id)>{{ $cat->displayName() }}</option>
                        @endforeach
                    </select>
                    <select name="difficulty" class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Semua Kesukaran</option>
                        @foreach (['mudah', 'sedang', 'sukar'] as $d)
                            <option value="{{ $d }}" @selected(($filters['difficulty'] ?? '') === $d)>{{ ucfirst($d) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Semua Status</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="archived" @selected(($filters['status'] ?? '') === 'archived')>Diarsipkan</option>
                    </select>
                    <div class="md:col-span-6 flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Filter</button>
                        <a href="{{ route('bank-soal.index') }}" class="px-4 py-2 bg-white border border-gray-300 text-xs font-semibold uppercase tracking-widest rounded-md text-gray-700 hover:bg-gray-50">Reset</a>
                    </div>
                </form>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Soal</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Jenis</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Kategori</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Kesukaran</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Bobot</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Ver.</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($questions as $q)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100 max-w-md">
                                    <a href="{{ route('bank-soal.show', $q) }}" class="hover:underline font-medium">{{ Str::limit(strip_tags($q->content), 90) }}</a>
                                    @if ($q->tags)
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @foreach ($q->tags as $tag)
                                                <span class="text-[11px] px-1.5 py-0.5 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 rounded">{{ $tag }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ $q->typeLabel() }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $q->category?->displayName() ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $q->difficulty ? ucfirst($q->difficulty) : '—' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ number_format($q->weight, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">v{{ $q->version }}</td>
                                <td class="px-4 py-3 text-sm">
                                    @if ($q->status === 'active')
                                        <span class="px-2 py-1 text-xs bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200 rounded">Aktif</span>
                                    @else
                                        <span class="px-2 py-1 text-xs bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded">Diarsipkan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm whitespace-nowrap">
                                    <a href="{{ route('bank-soal.show', $q) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline mr-2">Pratinjau</a>
                                    <a href="{{ route('bank-soal.edit', $q) }}" class="text-gray-600 dark:text-gray-300 hover:underline">Ubah</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Belum ada soal. <a href="{{ route('bank-soal.create') }}" class="text-indigo-600 hover:underline">Buat soal pertama</a> atau <a href="{{ route('bank-soal.import') }}" class="text-indigo-600 hover:underline">impor dari Moodle XML / Excel</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-4 py-3">
                    {{ $questions->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
