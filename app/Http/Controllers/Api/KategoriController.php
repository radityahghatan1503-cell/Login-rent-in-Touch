<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KategoriMobil;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    private function tenantId()
    {
        $user = auth()->user();

        abort_unless(
            $user->is_active && $user->id_tenant,
            403
        );

        return $user->id_tenant;
    }

    private function cari($id)
    {
        return KategoriMobil::where(
            'id_tenant', $this->tenantId()
        )->findOrFail($id);
    }

    private function aturan($id = null)
    {
        return [
            'nama_kategori' => [
                'required',
                'string',
                'max:50',
                Rule::unique(
                    'tb_kategori_mobil',
                    'nama_kategori'
                )->where(
                    'id_tenant', $this->tenantId()
                )->ignore($id, 'id_kategori')
            ],
            'deskripsi' => 'nullable|string|max:1000'
        ];
    }

    // READ: Menampilkan seluruh kategori
    public function index()
    {
        $kategori = KategoriMobil::where(
            'id_tenant', $this->tenantId()
        )->get();

        return response()->json($kategori);
    }

    // READ: Menampilkan detail kategori
    public function show($id)
    {
        return response()->json($this->cari($id));
    }

    // CREATE: Menambahkan kategori
    public function store(Request $request)
    {
        $data = $request->validate($this->aturan());

        $data['id_tenant'] = $this->tenantId();

        $kategori = KategoriMobil::create($data);

        return response()->json([
            'message' => 'Kategori berhasil ditambahkan',
            'data' => $kategori
        ], 201);
    }

    // UPDATE: Mengubah kategori
    public function update(Request $request, $id)
    {
        $kategori = $this->cari($id);

        $data = $request->validate(
            $this->aturan($kategori->id_kategori)
        );

        $kategori->update($data);

        return response()->json([
            'message' => 'Kategori berhasil diperbarui',
            'data' => $kategori
        ]);
    }

    // DELETE: Menghapus kategori
    public function destroy($id)
    {
        $kategori = $this->cari($id);

        if ($kategori->mobil()->exists()) {
            return response()->json([
                'message' => 'Kategori masih digunakan mobil'
            ], 409);
        }

        $kategori->delete();

        return response()->json([
            'message' => 'Kategori berhasil dihapus'
        ]);
    }
}