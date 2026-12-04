<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Riwayat Percakapan
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
            <div class="p-4 bg-green-100 text-green-800 sm:rounded-lg">
                {{ session('status') }}
            </div>
            @endif

            {{-- Pencarian & filter --}}
            <form method="GET" action="{{ route('percakapan.index') }}"
                class="bg-white shadow sm:rounded-lg p-4 flex flex-col gap-3 sm:flex-row">
                <input type="text" name="cari" value="{{ $cari }}"
                    placeholder="Cari nomor atau nama pelanggan..."
                    class="flex-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                <select name="status"
                    class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua status</option>
                    <option value="ai" @selected($status==='ai' )>Dijawab AI</option>
                    <option value="diambil_alih" @selected($status==='diambil_alih' )>Diambil alih admin</option>
                </select>

                <button type="submit"
                    class="px-4 py-2 bg-gray-800 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-700">
                    Cari
                </button>

                @if ($cari !== '' || $status !== '')
                <a href="{{ route('percakapan.index') }}"
                    class="px-4 py-2 border border-gray-300 text-gray-700 rounded-md text-xs font-semibold uppercase tracking-widest text-center hover:bg-gray-50">
                    Reset
                </a>
                @endif
            </form>

            {{-- Tabel --}}
            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pelanggan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pesan Terakhir</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($daftar as $item)
                        <tr>
                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                <div class="font-medium text-gray-900">{{ $item->nama_pelanggan ?: 'Tanpa nama' }}</div>
                                <div class="text-gray-500">{{ $item->nomor_pelanggan }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                @if ($item->pesanTerakhir)
                                <span class="text-gray-400">{{ $item->pesanTerakhir->peran === 'ai' ? 'AI:' : 'Pelanggan:' }}</span>
                                {{ \Illuminate\Support\Str::limit($item->pesanTerakhir->isi, 60) }}
                                @else
                                <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                {{ $item->pesan_terakhir_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $item->pesan_count }}</td>
                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                @if ($item->ai_aktif)
                                <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">AI aktif</span>
                                @else
                                <span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Diambil alih</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-right whitespace-nowrap">
                                <a href="{{ route('percakapan.show', $item) }}"
                                    class="text-indigo-600 hover:text-indigo-900">Buka</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">
                                Belum ada percakapan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $daftar->links() }}
            </div>
        </div>
    </div>
</x-app-layout>