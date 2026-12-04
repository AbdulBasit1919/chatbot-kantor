@php
$nilai = fn (string $kolom, $bawaan = '') => old(
$kolom,
isset($informasi) ? $informasi->{$kolom} : request()->query($kolom, $bawaan)
);
$aktifSekarang = old('aktif', isset($informasi) ? $informasi->aktif : true);
@endphp

<div class="space-y-6">
    <div>
        <x-input-label for="kategori" value="Kategori" />
        <x-text-input id="kategori" name="kategori" type="text" class="mt-1 block w-full"
            list="daftar-kategori" :value="$nilai('kategori')" required />
        <datalist id="daftar-kategori">
            @foreach ($saranKategori as $saran)
            <option value="{{ $saran }}"></option>
            @endforeach
        </datalist>
        <p class="mt-1 text-xs text-gray-500">Pilih dari saran atau ketik kategori baru.</p>
        <x-input-error :messages="$errors->get('kategori')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="judul" value="Judul" />
        <x-text-input id="judul" name="judul" type="text" class="mt-1 block w-full"
            :value="$nilai('judul')" required />
        <x-input-error :messages="$errors->get('judul')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="isi" value="Isi Informasi" />
        <textarea id="isi" name="isi" rows="8" required
            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ $nilai('isi') }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Tulis selengkap dan sejelas mungkin. AI hanya akan menjawab berdasarkan isi ini.</p>
        <x-input-error :messages="$errors->get('isi')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="urutan" value="Urutan (opsional)" />
        <x-text-input id="urutan" name="urutan" type="number" min="0" class="mt-1 block w-32"
            :value="$nilai('urutan', 0)" />
        <p class="mt-1 text-xs text-gray-500">Angka lebih kecil tampil lebih dulu dalam satu kategori.</p>
        <x-input-error :messages="$errors->get('urutan')" class="mt-2" />
    </div>

    <div class="flex items-center">
        <input id="aktif" name="aktif" type="checkbox" value="1" @checked($aktifSekarang)
            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
        <label for="aktif" class="ml-2 text-sm text-gray-700">Aktif (dipakai AI untuk menjawab)</label>
    </div>
</div>