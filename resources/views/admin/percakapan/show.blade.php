<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Percakapan: {{ $percakapan->nama_pelanggan ?: $percakapan->nomor_pelanggan }}
            </h2>
            <a href="{{ route('percakapan.index') }}" class="text-sm text-gray-600 hover:text-gray-900">&larr; Kembali</a>
        </div>
    </x-slot>

    @php
    $labelStatus = function ($peran, $status) {
    if ($peran === 'pelanggan') {
    return match ($status) {
    'diterima' => 'menunggu AI',
    'digabung' => 'digabung dengan pesan berikutnya',
    'dilewati' => 'tidak dibalas AI',
    'gagal' => 'gagal diproses',
    default => '',
    };
    }

    return match ($status) {
    'gagal' => 'gagal terkirim',
    default => '',
    };
    };
    @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
            <div class="p-4 bg-green-100 text-green-800 sm:rounded-lg">
                {{ session('status') }}
            </div>
            @endif

            {{-- Panel status & ambil alih --}}
            <div class="bg-white shadow sm:rounded-lg p-4 space-y-3">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="text-sm text-gray-500">Nomor pelanggan</div>
                        <div class="font-medium text-gray-900">{{ $percakapan->nomor_pelanggan }}</div>
                        <div class="mt-1">
                            @if ($percakapan->ai_aktif)
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">AI aktif</span>
                            @else
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Diambil alih admin</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="https://wa.me/{{ $percakapan->nomor_pelanggan }}" target="_blank" rel="noopener"
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-50">
                            Buka di WhatsApp
                        </a>

                        <form method="POST" action="{{ route('percakapan.ai', $percakapan) }}">
                            @csrf
                            @method('PATCH')
                            @if ($percakapan->ai_aktif)
                            <input type="hidden" name="aktif" value="0">
                            <button type="submit"
                                class="px-4 py-2 bg-yellow-500 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-yellow-600">
                                Ambil alih
                            </button>
                            @else
                            <input type="hidden" name="aktif" value="1">
                            <button type="submit"
                                class="px-4 py-2 bg-green-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-green-700">
                                Aktifkan AI
                            </button>
                            @endif
                        </form>
                    </div>
                </div>

                <p class="text-xs text-gray-500">
                    @if ($percakapan->ai_aktif)
                    Klik <strong>Ambil alih</strong> sebelum membalas pelanggan ini dari aplikasi WhatsApp di HP kantor, supaya AI tidak ikut membalas.
                    @else
                    Pesan pelanggan tetap tersimpan, tetapi AI tidak membalas. Klik <strong>Aktifkan AI</strong> bila Anda sudah selesai menangani.
                    @endif
                    Balasan yang Anda ketik dari HP tidak tercatat di halaman ini.
                </p>
            </div>

            {{-- Isi percakapan --}}
            <div class="bg-white shadow sm:rounded-lg p-4">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-sm text-gray-500">
                        @if ($totalPesan > $pesan->count())
                        Menampilkan {{ $pesan->count() }} dari {{ $totalPesan }} pesan terbaru
                        @else
                        {{ $totalPesan }} pesan
                        @endif
                    </span>
                    <a href="{{ route('percakapan.show', $percakapan) }}" class="text-sm text-indigo-600 hover:text-indigo-900">Muat ulang</a>
                </div>

                <div class="space-y-3">
                    @forelse ($pesan as $p)
                    @php($dariAi = $p->peran === 'ai')
                    <div class="flex {{ $dariAi ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[80%]">
                            <div class="px-3 py-2 rounded-lg text-sm {{ $dariAi ? 'bg-green-100 text-gray-900' : 'bg-gray-100 text-gray-900' }}">
                                {!! nl2br(e($p->isi)) !!}
                            </div>
                            <div class="mt-1 text-xs text-gray-400 {{ $dariAi ? 'text-right' : '' }}">
                                {{ $dariAi ? 'AI' : 'Pelanggan' }} &middot; {{ $p->created_at->format('d/m/Y H:i') }}
                                @if ($labelStatus($p->peran, $p->status) !== '')
                                &middot; <span class="{{ $p->status === 'gagal' ? 'text-red-500' : 'text-yellow-600' }}">{{ $labelStatus($p->peran, $p->status) }}</span>
                                @endif
                            </div>
                            @if ($p->status === 'gagal' && $p->catatan_error)
                            <div class="mt-1 text-xs text-red-500 break-words">{{ \Illuminate\Support\Str::limit($p->catatan_error, 200) }}</div>
                            @endif
                        </div>
                    </div>
                    @empty
                    <p class="text-center text-sm text-gray-500 py-6">Belum ada pesan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>