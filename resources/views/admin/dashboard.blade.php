<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard
        </h2>
    </x-slot>

    @php
    $kartu = [
    ['judul' => 'Informasi Kantor', 'nilai' => $totalInformasi],
    ['judul' => 'Percakapan', 'nilai' => $totalPercakapan],
    ['judul' => 'Sedang Diambil Alih', 'nilai' => $totalDiambilAlih],
    ['judul' => 'Total Pesan', 'nilai' => $totalPesan],
    ['judul' => 'Pertanyaan Belum Terjawab', 'nilai' => $totalTakTerjawab],
    ];
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($kartu as $k)
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">{{ $k['judul'] }}</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ $k['nilai'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>