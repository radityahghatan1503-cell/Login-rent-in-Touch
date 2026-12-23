<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\MilikTenant;
use App\Http\Controllers\Controller;
use App\Models\Mobil;
use App\Support\Validasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** CRUD unit mobil milik mitra (JSON) - tabel tb_mobil. */
class MobilController extends Controller
{
    use MilikTenant;

    private const STATUS = ['tersedia', 'disewa', 'perawatan', 'nonaktif'];

    private const ATRIBUT = [
        'id_kategori' => 'kategori',
        'plat_nomor' => 'plat nomor',
        'kapasitas_penumpang' => 'kapasitas',
        'harga_per_hari' => 'harga per hari',
        'bahan_bakar' => 'bahan bakar',
        'cc' => 'kapasitas mesin (cc)',
        'pajak_mobil' => 'jatuh tempo pajak',
        'harga_mobil' => 'harga mobil',
        'dp_persen' => 'DP',
    ];

    /** GET /api/mobil?status=tersedia&q=avanza */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $cari = trim((string) $request->query('q', ''));

        $mobil = Mobil::with('kategori')
            ->where('id_tenant', $this->idTenant())
            ->when(in_array($status, self::STATUS, true), fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari) {
                $like = '%' . addcslashes($cari, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('plat_nomor', 'like', $like)
                    ->orWhere('merek', 'like', $like)
                    ->orWhere('model', 'like', $like));
            })
            ->orderBy('merek')->orderBy('model')
            ->paginate(25)
            ->withQueryString();

        $mobil->getCollection()->transform(fn ($m) => $this->tampil($m));

        return response()->json($mobil);
    }

    /** GET /api/mobil/{id} */ //READ
    public function show($id): JsonResponse
    {
        $mobil = $this->cari($id)->load('kategori');

        return response()->json(['data' => $this->tampil($mobil)]);
    }

    /** POST /api/mobil */ //CREATE
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->aturan(null), $this->pesan(), self::ATRIBUT);

        unset($data['foto']);
        $data['id_tenant'] = $this->idTenant();
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('mobil', 'public');
        }

        $mobil = Mobil::create($data)->load('kategori');

        return response()->json([
            'message' => 'Mobil berhasil ditambahkan.',
            'data'    => $this->tampil($mobil->fresh('kategori')),
        ], 201);
    }

    /** PUT /api/mobil/{id}  (kalau upload foto: POST + field _method=PUT, form-data) */
    public function update(Request $request, $id): JsonResponse
    {
        $mobil = $this->cari($id);
        $data = $request->validate($this->aturan($mobil), $this->pesan(), self::ATRIBUT);

        unset($data['foto']);
        // Status "disewa" diatur otomatis oleh alur pemesanan.
        if ($mobil->status === 'disewa') {
            unset($data['status']);
        }
        if ($request->hasFile('foto')) {
            if ($mobil->foto) {
                Storage::disk('public')->delete($mobil->foto);
            }
            $data['foto'] = $request->file('foto')->store('mobil', 'public');
        }

        $mobil->update($data);

        return response()->json([
            'message' => 'Data mobil berhasil diperbarui.',
            'data'    => $this->tampil($mobil->fresh('kategori')),
        ]);
    }

    /** DELETE /api/mobil/{id}  -> "hapus" = status jadi nonaktif, data tetap tersimpan. */
    public function destroy($id): JsonResponse
    {
        $mobil = $this->cari($id);

        if ($mobil->status === 'disewa') {
            return response()->json([
                'message' => 'Mobil sedang disewa, tidak bisa dinonaktifkan.',
            ], 422);
        }

        $mobil->update(['status' => 'nonaktif']);

        return response()->json(['message' => 'Mobil dinonaktifkan.']);
    }

    private function cari($id): Mobil
    {
        return Mobil::where('id_tenant', $this->idTenant())->findOrFail($id);
    }

    /** Tambahkan foto_url agar foto langsung bisa dibuka dari hasil API. */
    private function tampil(Mobil $mobil): array
    {
        return $mobil->toArray() + [
            'foto_url' => $mobil->foto ? asset('storage/' . $mobil->foto) : null,
        ];
    }

    private function pesan(): array
    {
        return Validasi::pesan() + [
            'date' => 'Format :attribute belum benar.',
        ];
    }
private function aturan(?Mobil $mobil): array
{
    $wajib = $mobil ? ['sometimes', 'required'] : ['required'];

    return [
        'id_kategori' => [...$wajib, Rule::exists('tb_kategori_mobil', 'id_kategori')->where('id_tenant', $this->idTenant())],
        'plat_nomor' => [...$wajib, 'string', 'max:15', Rule::unique('tb_mobil', 'plat_nomor')->ignore($mobil?->id_mobil, 'id_mobil')],
        'merek' => [...$wajib, 'string', 'max:50'],
        'model' => [...$wajib, 'string', 'max:50'],
        'tahun' => [...$wajib, 'integer', 'between:1990,' . (now()->year + 1)],
        'warna' => ['nullable', 'string', 'max:30'],
        'transmisi' => [...$wajib, 'in:manual,matic'],
        'bahan_bakar' => [...$wajib, 'in:bensin,diesel,listrik,hybrid'],
        'kapasitas_penumpang' => [...$wajib, 'integer', 'between:1,20'],
        'harga_per_hari' => [...$wajib, 'numeric', 'min:0', 'max:99999999'],
        'cc' => ['nullable', 'integer', 'between:50,10000'],
        'pajak_mobil' => ['nullable', 'date'],
        'harga_mobil' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
        'dp_persen' => ['nullable', 'integer', 'between:0,100'],
        'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        'status' => $mobil?->status === 'disewa'
            ? ['nullable']
            : [...$wajib, 'in:tersedia,perawatan,nonaktif'],
    ];
}
}