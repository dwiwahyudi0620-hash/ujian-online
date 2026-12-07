<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Ruangan Ujian
            </h2>
            <a href="{{ route('rooms.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">+ Buat Ruangan</a>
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

            @foreach ($rooms as $room)
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $room->name }} <span class="text-sm font-normal text-gray-500">— {{ $room->location ?? 'tanpa lokasi' }} · kapasitas {{ $room->capacity }}</span></h3>
                        <span class="text-xs text-gray-500">{{ $room->sessions->count() }} sesi</span>
                    </div>
                    <p class="mt-3 text-sm text-gray-700 dark:text-gray-300">Pengawas:
                        @forelse ($room->supervisors as $sup)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-gray-100 dark:bg-gray-700 rounded text-xs">
                                {{ $sup->name }}
                                <form method="POST" action="{{ route('rooms.remove-supervisor', [$room, $sup]) }}" class="inline" onsubmit="return confirm('Lepas pengawas ini dari ruangan?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 font-bold" title="Lepas">×</button>
                                </form>
                            </span>
                        @empty
                            <span class="text-gray-500">belum ada pengawas ditugaskan.</span>
                        @endforelse
                    </p>
                    <form method="POST" action="{{ route('rooms.assign-supervisor', $room) }}" class="mt-3 flex gap-2">
                        @csrf
                        <input type="email" name="email" required placeholder="Email akun Pengawas"
                               class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                        <button type="submit" class="px-3 py-2 bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-800 rounded-md text-xs font-semibold">Tugaskan Pengawas</button>
                    </form>
                </div>
            @endforeach

            @if ($rooms->isEmpty())
                <p class="text-sm text-gray-500">Belum ada ruangan. Klik "Buat Ruangan" untuk membuat ruangan pertama.</p>
            @endif

            {{ $rooms->links() }}
        </div>
    </div>
</x-app-layout>
