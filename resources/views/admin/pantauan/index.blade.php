<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Pantauan Sistem</h2>
            <a href="{{ route('pantauan.index') }}" class="text-sm text-indigo-600 hover:text-indigo-900">Muat ulang</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
            <div class="p-4 bg-green-100 text-green-800 sm:rounded-lg">{{ session('status') }}</div>
            @endif
            @if (session('error'))
            <div class="p-4 bg-red-100 text-red-800 sm:rounded-lg">{{ session('error') }}</div>
            @endif

            {{-- Peringatan --}}
            @if ($pesanTertahan > 0)
            <div class="p-4 bg-red-100 text-red-800 text-sm sm:rounded-lg">
                Ada <strong>{{ $pesanTertahan }}</strong> pesan pelanggan yang menunggu lebih dari 5 menit.
                Worker queue kemungkinan tidak berjalan. Jalankan <code>php artisan queue:work</code>
                (atau <code>queue:listen</code> saat pengembangan).
            </div>
            @endif
            @if ($informasiAktif === 0)
            <div class="p-4 bg-yellow-100 text-yellow-800 text-sm sm:rounded-lg">
                Belum ada informasi kantor yang aktif. Semua pertanyaan akan dijawab "informasi belum tersedia".
            </div>
            @endif

            {{-- Kartu ringkas --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Job menunggu di antrean</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $jobMenunggu }}</p>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Job gagal (failed_jobs)</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $jobGagal }}</p>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Pesan pelanggan gagal</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $jumlahPesanGagal }}</p>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Informasi kantor aktif</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $informasiAktif }}</p>
                </div>
            </div>

            {{-- Konfigurasi --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-800 mb-3">Konfigurasi (.env)</h3>
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($konfigurasi as $k)
                    <li class="py-2 flex items-center justify-between">
                        <span class="font-mono text-gray-700">{{ $k['nama'] }}</span>
                        @if ($k['terisi'])
                        <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                            Terisi{{ $k['nilai'] ? ': '.$k['nilai'] : '' }}
                        </span>
                        @else
                        <span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">Belum diisi</span>
                        @endif
                    </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-gray-500">Nilai rahasia tidak ditampilkan. Setelah mengubah .env, jalankan <code>php artisan config:clear</code>.</p>
            </div>

            {{-- Pesan gagal --}}
            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <div class="px-6 pt-6">
                    <h3 class="font-semibold text-gray-800">Pesan pelanggan yang gagal diproses (20 terbaru)</h3>
                    <p class="text-xs text-gray-500 mt-1">Perbaiki penyebabnya dulu (misalnya API key), lalu klik Proses ulang.</p>
                </div>
                <table class="min-w-full divide-y divide-gray-200 mt-3">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pelanggan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pesan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Penyebab</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($pesanGagal as $p)
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">{{ $p->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                @if ($p->percakapan)
                                <a href="{{ route('percakapan.show', $p->percakapan) }}" class="text-indigo-600 hover:text-indigo-900">
                                    {{ $p->percakapan->nama_pelanggan ?: $p->percakapan->nomor_pelanggan }}
                                </a>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900">{{ \Illuminate\Support\Str::limit($p->isi, 60) }}</td>
                            <td class="px-4 py-3 text-xs text-red-600 break-words max-w-xs">{{ \Illuminate\Support\Str::limit($p->catatan_error, 160) }}</td>
                            <td class="px-4 py-3 text-sm text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('pantauan.ulang', $p) }}">
                                    @csrf
                                    <button type="submit" class="text-indigo-600 hover:text-indigo-900">Proses ulang</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Tidak ada pesan gagal.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>