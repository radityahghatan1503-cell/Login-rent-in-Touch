<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use App\Models\RiwayatService;
use App\Support\Validasi;
use Illuminate\Http\Request;

/**
 * CRUD riwayat service mobil (tabel riwayat_service).
 *
 * Dipakai dua panel dengan rute berbeda:
 *  - mitra  (mitra.mobil.service.*) : hanya mobil milik tenant akunnya
 *  - admin  (admin.mobil.service.*) : mobil semua mitra
 * Daftar service ditampilkan di halaman detail mobil, jadi tidak ada index/show terpisah.
 */
class RiwayatServiceController extends Controller
{
    private const ATRIBUT = [
        'tanggal_service' => 'tanggal service',
        'jenis_service' => 'jenis service',
        'kilometer' => 'kilometer',
        'biaya' => 'biaya',
    ];

    public function create($mobil)
    {
        return view('mobil.service-form', [
            'mobil' => $this->cariMobil($mobil),
            'service' => null,
            'prefix' => $this->prefix(),
        ]);
    }

    public function store(Request $request, $mobil)
    {
        $mobil = $this->cariMobil($mobil);
        $data = $request->validate($this->aturan(), $this->pesan(), self::ATRIBUT);

        $data['id_mobil'] = $mobil->id_mobil;
        $data['id_tenant'] = $mobil->id_tenant;
        RiwayatService::create($data);

        return $this->kembali($mobil)->with('success', 'Riwayat service berhasil ditambahkan.');
    }

    public function edit($mobil, $service)
    {
        $mobil = $this->cariMobil($mobil);

        return view('mobil.service-form', [
            'mobil' => $mobil,
            'service' => $this->cariService($mobil, $service),
            'prefix' => $this->prefix(),
        ]);
    }

    public function update(Request $request, $mobil, $service)
    {
        $mobil = $this->cariMobil($mobil);
        $service = $this->cariService($mobil, $service);
        $data = $request->validate($this->aturan(), $this->pesan(), self::ATRIBUT);

        $service->update($data);

        return $this->kembali($mobil)->with('success', 'Riwayat service berhasil diperbarui.');
    }

    public function destroy($mobil, $service)
    {
        $mobil = $this->cariMobil($mobil);
        $this->cariService($mobil, $service)->delete();

        return $this->kembali($mobil)->with('success', 'Riwayat service dihapus.');
    }

    /** "admin" untuk super admin, "mitra" untuk admin rental/staf. */
    private function prefix(): string
    {
        return auth()->user()->hasRole('admin') ? 'admin' : 'mitra';
    }

    private function kembali(Mobil $mobil)
    {
        return redirect()->route($this->prefix() . '.mobil.show', $mobil->id_mobil);
    }

    /** Mitra hanya boleh menyentuh mobil tenant-nya sendiri; super admin bebas. */
    private function cariMobil($id): Mobil
    {
        $query = Mobil::query();

        if ($this->prefix() === 'mitra') {
            $idTenant = auth()->user()->id_tenant;
            abort_if(! $idTenant, 403, 'Akun ini belum terhubung ke mitra rental.');
            $query->where('id_tenant', $idTenant);
        }

        return $query->findOrFail($id);
    }

    private function cariService(Mobil $mobil, $id): RiwayatService
    {
        return RiwayatService::where('id_mobil', $mobil->id_mobil)->findOrFail($id);
    }

    private function pesan(): array
    {
        return Validasi::pesan() + [
            'date' => 'Format :attribute belum benar.',
            'before_or_equal' => ':Attribute tidak boleh lebih dari hari ini.',
        ];
    }

    private function aturan(): array
    {
        return [
            'tanggal_service' => ['required', 'date', 'before_or_equal:today'],
            'jenis_service' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'bengkel' => ['nullable', 'string', 'max:100'],
            'kilometer' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'biaya' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }
}
