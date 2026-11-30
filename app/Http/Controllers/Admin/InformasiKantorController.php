<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InformasiKantor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InformasiKantorController extends Controller
{
    public function index(Request $request): View
    {
        $cari = $request->string('cari')->toString();
        $kategori = $request->string('kategori')->toString();

        $daftar = InformasiKantor::query()
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('judul', 'like', "%{$cari}%")
                        ->orWhere('isi', 'like', "%{$cari}%");
                });
            })
            ->when($kategori !== '', fn($query) => $query->where('kategori', $kategori))
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $daftarKategori = InformasiKantor::query()
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return view('admin.informasi.index', [
            'daftar' => $daftar,
            'daftarKategori' => $daftarKategori,
            'cari' => $cari,
            'kategori' => $kategori,
        ]);
    }

    public function create(): View
    {
        return view('admin.informasi.create', [
            'saranKategori' => $this->saranKategori(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        InformasiKantor::create($this->validasi($request));

        return redirect()
            ->route('informasi.index')
            ->with('status', 'Informasi berhasil ditambahkan.');
    }

    public function edit(InformasiKantor $informasi): View
    {
        return view('admin.informasi.edit', [
            'informasi' => $informasi,
            'saranKategori' => $this->saranKategori(),
        ]);
    }

    public function update(Request $request, InformasiKantor $informasi): RedirectResponse
    {
        $informasi->update($this->validasi($request));

        return redirect()
            ->route('informasi.index')
            ->with('status', 'Informasi berhasil diperbarui.');
    }

    public function destroy(InformasiKantor $informasi): RedirectResponse
    {
        $informasi->delete();

        return redirect()
            ->route('informasi.index')
            ->with('status', 'Informasi berhasil dihapus.');
    }

    public function toggle(InformasiKantor $informasi): RedirectResponse
    {
        $informasi->update(['aktif' => ! $informasi->aktif]);

        $pesan = $informasi->aktif
            ? 'Informasi diaktifkan.'
            : 'Informasi dinonaktifkan.';

        return back()->with('status', $pesan);
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'kategori' => ['required', 'string', 'max:100'],
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'max:5000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'kategori.required' => 'Kategori wajib diisi.',
            'judul.required' => 'Judul wajib diisi.',
            'isi.required' => 'Isi informasi wajib diisi.',
            'isi.max' => 'Isi informasi maksimal 5000 karakter.',
            'urutan.integer' => 'Urutan harus berupa angka.',
        ]);

        $data['urutan'] = $data['urutan'] ?? 0;
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }

    /**
     * Saran kategori: gabungan kategori umum dan kategori yang sudah pernah dipakai.
     */
    private function saranKategori(): array
    {
        $umum = [
            'Jam Operasional',
            'Alamat & Lokasi',
            'Kontak',
            'Layanan',
            'Biaya & Tarif',
            'Persyaratan',
            'Prosedur',
            'Lain-lain',
        ];

        $terpakai = InformasiKantor::query()->distinct()->pluck('kategori')->all();

        return array_values(array_unique(array_merge($umum, $terpakai)));
    }
}
