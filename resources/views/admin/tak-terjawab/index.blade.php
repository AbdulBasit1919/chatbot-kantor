<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Pertanyaan Tak Terjawab
            </h2>
            <span class="text-sm text-gray-500">{{ $jumlahBelum }} belum ditangani</span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
            <div class="p-4 bg-green-100 text-green-800 sm:rounded-lg">{{ session('status') }}</div>
            @endif

            <div class="p-4 bg-blue-50 text-blue-800 text-sm sm:rounded-lg">
                Ini pertanyaan pelanggan yang tidak ditemukan jawabannya di informasi kantor. Klik
                <strong>Tambah informasi</strong> untuk melengkapi datanya, lalu tandai selesai.
            </div>

            <form method="GET" action="{{ route('tak-terjawab.index') }}"
                class="bg-white shadow sm:rounded-lg p-4 flex flex-col gap-3 sm:flex-row">
                <input type="text" name="cari" value="{{ $cari }}" placeholder="Cari pertanyaan..."
                    class="flex-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                <select name="status"
                    class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="belum" @selected($status==='belum' )>Belum ditangani</option>
                    <option value="sudah" @selected($status==='sudah' )>Sudah ditangani</option>
                    <option value="semua" @selected($status==='semua' )>Semua</option>
                </select>

                <button type="submit"
                    class="px-4 py-2 bg-gray-800 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-700">
                    Cari
                </button>
            </form>

            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pelanggan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pertanyaan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($daftar as $item)
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                {{ $item->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                @if ($item->percakapan)
                                <a href="{{ route('percakapan.show', $item->percakapan) }}"
                                    class="text-indigo-600 hover:text-indigo-900">
                                    {{ $item->percakapan->nama_pelanggan ?: $item->percakapan->nomor_pelanggan }}
                                </a>
                                @else
                                <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900">{{ \Illuminate\Support\Str::limit($item->pertanyaan, 120) }}</td>
                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                @if ($item->sudah_ditangani)
                                <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">Ditangani</span>
                                @else
                                <span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Belum</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-right whitespace-nowrap">
                                <a href="{{ route('informasi.create', ['judul' => \Illuminate\Support\Str::limit($item->pertanyaan, 200, '')]) }}"
                                    class="text-indigo-600 hover:text-indigo-900">Tambah informasi</a>

                                <form method="POST" action="{{ route('tak-terjawab.tangani', $item) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="selesai" value="{{ $item->sudah_ditangani ? 0 : 1 }}">
                                    <button type="submit" class="ml-3 text-green-700 hover:text-green-900">
                                        {{ $item->sudah_ditangani ? 'Buka lagi' : 'Tandai selesai' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('tak-terjawab.destroy', $item) }}" class="inline"
                                    onsubmit="return confirm('Hapus pertanyaan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ml-3 text-red-600 hover:text-red-900">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">
                                Tidak ada pertanyaan pada filter ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $daftar->links() }}</div>
        </div>
    </div>
</x-app-layout>