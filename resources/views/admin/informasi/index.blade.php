<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Informasi Kantor
            </h2>
            <a href="{{ route('informasi.create') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                + Tambah Informasi
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
            <div class="p-4 bg-green-100 text-green-800 sm:rounded-lg">
                {{ session('status') }}
            </div>
            @endif

            {{-- Pencarian & filter --}}
            <form method="GET" action="{{ route('informasi.index') }}"
                class="bg-white shadow sm:rounded-lg p-4 flex flex-col gap-3 sm:flex-row">
                <input type="text" name="cari" value="{{ $cari }}"
                    placeholder="Cari judul atau isi..."
                    class="flex-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                <select name="kategori"
                    class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua kategori</option>
                    @foreach ($daftarKategori as $item)
                    <option value="{{ $item }}" @selected($kategori===$item)>{{ $item }}</option>
                    @endforeach
                </select>

                <button type="submit"
                    class="px-4 py-2 bg-gray-800 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-700">
                    Cari
                </button>

                @if ($cari !== '' || $kategori !== '')
                <a href="{{ route('informasi.index') }}"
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
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Judul</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Isi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Urutan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($daftar as $item)
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">{{ $item->kategori }}</td>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $item->judul }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ \Illuminate\Support\Str::limit($item->isi, 80) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $item->urutan }}</td>
                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                <form method="POST" action="{{ route('informasi.toggle', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="px-2 py-1 rounded-full text-xs font-semibold {{ $item->aktif ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' }}">
                                        {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-sm text-right whitespace-nowrap">
                                <a href="{{ route('informasi.edit', $item) }}"
                                    class="text-indigo-600 hover:text-indigo-900">Ubah</a>
                                <form method="POST" action="{{ route('informasi.destroy', $item) }}"
                                    class="inline"
                                    onsubmit="return confirm('Hapus informasi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ml-3 text-red-600 hover:text-red-900">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">
                                Belum ada informasi. Klik "+ Tambah Informasi" untuk mulai mengisi.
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