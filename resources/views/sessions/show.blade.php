<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $session->name }}
            </h2>
            <a href="{{ route('sessions.index') }}" class="text-sm text-indigo-600 hover:underline">← Daftar Sesi</a>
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

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div><p class="text-gray-500 text-xs">Ujian</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $session->exam?->title ?? '—' }}</p></div>
                    <div><p class="text-gray-500 text-xs">Ruangan</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $session->room?->name ?? '—' }} (kap. {{ $session->room?->capacity ?? '—' }})</p></div>
                    <div><p class="text-gray-500 text-xs">Jadwal</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $session->starts_at?->format('d M Y H:i') ?? '—' }} s.d. {{ $session->ends_at?->format('d M Y H:i') ?? '—' }}</p></div>
                    <div><p class="text-gray-500 text-xs">Status</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ ucfirst($session->status) }}</p></div>
                    <div><p class="text-gray-500 text-xs">Token sesi</p><p class="font-mono font-semibold text-gray-900 dark:text-gray-100">{{ $session->token ?? '—' }}</p></div>
                    <div><p class="text-gray-500 text-xs">Peserta</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $participants->total() }} siswa</p></div>
                </div>
                <div class="flex flex-wrap gap-3 mt-4">
                    <form method="POST" action="{{ route('sessions.status', $session) }}" class="flex gap-2 items-center">
                        @csrf
                        <select name="status" class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                            @foreach (['draft', 'active', 'closed'] as $st)
                                <option value="{{ $st }}" {{ $session->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-3 py-2 bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-800 rounded-md text-xs font-semibold">Ubah Status</button>
                    </form>
                    <form method="POST" action="{{ route('sessions.regenerate-token', $session) }}">
                        @csrf
                        <button type="submit" onclick="return confirm('Buat token sesi baru? Token lama tidak berlaku lagi.');" class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md text-xs font-semibold text-gray-700 dark:text-gray-200">Token Baru</button>
                    </form>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Tambah Peserta</h3>
                    <form method="POST" action="{{ route('sessions.add-participant', $session) }}" class="flex gap-2">
                        @csrf
                        <input type="email" name="email" required placeholder="Email akun siswa (mis. siswa@example.com)"
                               class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                        <button type="submit" class="px-3 py-2 bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-800 rounded-md text-xs font-semibold">Tambah</button>
                    </form>
                    <p class="mt-2 text-xs text-gray-500">Catatan: kolom ini menerima email akun siswa. Pilih dari daftar akun yang sudah ada.</p>
                    <form method="POST" action="{{ route('sessions.import-participants', $session) }}" enctype="multipart/form-data" class="mt-5 space-y-2">
                        @csrf
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Impor peserta dari CSV</label>
                        <input type="file" name="file" accept=".csv,.txt" required class="block w-full text-sm text-gray-700 dark:text-gray-300">
                        <p class="text-xs text-gray-500">Format: baris pertama header <code>email,nama,rombel</code>. Peserta dicocokkan berdasarkan email akun siswa yang sudah ada; baris yang tidak cocok dilaporkan dan dilewati.</p>
                        <button type="submit" class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md text-xs font-semibold text-gray-700 dark:text-gray-200">Impor CSV</button>
                    </form>
                </div>

                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Daftar Hadir ({{ $participants->total() }})</h3>
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        <thead><tr><th class="px-2 py-2 text-left font-medium text-gray-500">Siswa</th><th class="px-2 py-2 text-left font-medium text-gray-500">Hadir</th><th class="px-2 py-2"></th></tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($participants as $p)
                                <tr>
                                    <td class="px-2 py-2 text-gray-900 dark:text-gray-100">{{ $p->user?->name ?? ('siswa #'.$p->user_id) }}<br><span class="text-xs text-gray-500">{{ $p->user?->email ?? '' }}</span></td>
                                    <td class="px-2 py-2">{{ $p->attendance === 'hadir' ? 'Hadir '.($p->attendance_at?->format('H:i') ?? '') : 'Belum' }}</td>
                                    <td class="px-2 py-2 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('sessions.toggle-attendance', [$session, $p]) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-indigo-600 hover:underline text-xs font-semibold">{{ $p->attendance === 'hadir' ? 'Batalkan' : 'Tandai hadir' }}</button>
                                        </form>
                                        <span class="text-gray-300 mx-1">|</span>
                                        <form method="POST" action="{{ route('sessions.remove-participant', [$session, $p]) }}" class="inline" onsubmit="return confirm('Hapus peserta ini dari sesi?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:underline text-xs font-semibold">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-2 py-4 text-center text-gray-500">Belum ada peserta.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    {{ $participants->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
