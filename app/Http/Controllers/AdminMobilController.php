<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use App\Models\Tenant;
use Illuminate\Http\Request;

/** Tampilan (read-only) mobil semua mitra untuk super admin. */
class AdminMobilController extends Controller
{
    private const STATUS = ['tersedia', 'disewa', 'perawatan', 'nonaktif'];

    public function index(Request $request)
    {
        $status = $request->query('status');
        $cari = trim((string) $request->query('q', ''));
        $idTenant = $request->query('tenant');

        $mobil = Mobil::with(['kategori', 'tenant'])
            ->when(in_array($status, self::STATUS, true), fn ($q) => $q->where('status', $status))
            ->when(ctype_digit((string) $idTenant), fn ($q) => $q->where('id_tenant', (int) $idTenant))
            ->when($cari !== '', function ($q) use ($cari) {
                $like = '%' . addcslashes($cari, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('plat_nomor', 'like', $like)
                    ->orWhere('merek', 'like', $like)
                    ->orWhere('model', 'like', $like));
            })
            ->orderBy('id_tenant')->orderBy('merek')->orderBy('model')
            ->paginate(10)
            ->withQueryString();

        $tenants = Tenant::orderBy('nama_rental')->pluck('nama_rental', 'id_tenant');

        return view('admin.mobil.index', compact('mobil', 'tenants', 'status', 'cari', 'idTenant'));
    }

    public function show($id)
    {
        $mobil = Mobil::with(['kategori', 'tenant'])->findOrFail($id);
        $service = $mobil->riwayatService()->orderByDesc('tanggal_service')->orderByDesc('id_service')->get();

        return view('mobil.show', ['mobil' => $mobil, 'service' => $service, 'prefix' => 'admin']);
    }
}
