<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MilikTenant;
use App\Models\HonorGaji;
use App\Models\Supir;
use App\Models\User;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Pencatatan honor staff dan gaji (tabel tb_honor_gaji), per mitra.
 * Data gaji bersifat sensitif, jadi hanya Admin Rental (bukan staff) yang boleh mengakses.
 */
class HonorGajiController extends Controller
{
    use MilikTenant;

    private const ATRIBUT = [
        'penerima' => 'penerima',
        'jenis' => 'jenis',
        'periode_bulan' => 'bulan',
        'periode_tahun' => 'tahun',
        'gaji_pokok' => 'gaji pokok',
        'tunjangan' => 'tunjangan',
        'potongan' => 'potongan',
        'status' => 'status',
        'tanggal_bayar' => 'tanggal bayar',
        'catatan' => 'catatan',
    ];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(
                $request->user()?->role === User::ROLE_ADMIN_RENTAL,
                403,
                'Honor dan gaji hanya dapat dikelola oleh Admin Rental.'
            );

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        // Tanpa filter, tampilkan bulan berjalan. Pilih "Semua bulan" untuk melihat setahun penuh.
        $adaFilter = $request->hasAny(['bulan', 'tahun', 'status', 'jenis']);
        $tahun = (int) ($request->input('tahun') ?: now()->year);
        $bulan = $adaFilter ? (int) $request->input('bulan') : now()->month;
        $status = $request->input('status');
        $jenis = $request->input('jenis');

        $honor = HonorGaji::where('id_tenant', $this->idTenant())
            ->where('periode_tahun', $tahun)
            ->when($bulan >= 1 && $bulan <= 12, fn ($q) => $q->where('periode_bulan', $bulan))
            ->when(in_array($status, ['belum_dibayar', 'dibayar'], true), fn ($q) => $q->where('status', $status))
            ->when(in_array($jenis, ['honor', 'gaji'], true), fn ($q) => $q->where('jenis', $jenis))
            ->orderByDesc('periode_bulan')
            ->orderBy('nama_penerima')
            ->get();

        $ringkasan = [
            'total' => $honor->sum('total'),
            'dibayar' => $honor->where('status', 'dibayar')->sum('total'),
            'belum' => $honor->where('status', 'belum_dibayar')->sum('total'),
        ];

        return view('mitra.honor.index', compact('honor', 'ringkasan', 'tahun', 'bulan', 'status', 'jenis'));
    }

    public function create()
    {
        return view('mitra.honor.form', ['honor' => null] + $this->pilihanPenerima(null));
    }

    public function store(Request $request)
    {
        HonorGaji::create($this->dataTervalidasi($request) + ['id_tenant' => $this->idTenant()]);

        return redirect()->route('mitra.honor.index')->with('success', 'Honor/gaji berhasil dicatat.');
    }

    public function edit($id)
    {
        $honor = $this->cari($id);

        return view('mitra.honor.form', ['honor' => $honor] + $this->pilihanPenerima($honor));
    }

    public function update(Request $request, $id)
    {
        $honor = $this->cari($id);
        $honor->update($this->dataTervalidasi($request));

        return redirect()->route('mitra.honor.index')->with('success', 'Data honor/gaji berhasil diperbarui.');
    }

    public function bayar($id)
    {
        $honor = $this->cari($id);

        if (! $honor->sudahDibayar()) {
            $honor->update(['status' => 'dibayar', 'tanggal_bayar' => now()->toDateString()]);
        }

        return back()->with('success', 'Honor/gaji untuk ' . $honor->nama_penerima . ' ditandai sudah dibayar.');
    }

    public function destroy($id)
    {
        $honor = $this->cari($id);
        $honor->delete();

        return redirect()->route('mitra.honor.index')->with('success', 'Catatan honor/gaji dihapus.');
    }

    private function cari($id): HonorGaji
    {
        return HonorGaji::where('id_tenant', $this->idTenant())->findOrFail($id);
    }

    /** Pilihan penerima di form: staff aktif dan supir milik mitra ini (penerima yang sedang diubah selalu ikut tampil). */
    private function pilihanPenerima(?HonorGaji $honor): array
    {
        $t = $this->idTenant();

        $staff = User::where('id_tenant', $t)
            ->where('role', User::ROLE_STAFF)
            ->where(fn ($q) => $q->where('is_active', 1)->when($honor?->id_user, fn ($qq) => $qq->orWhere('id_user', $honor->id_user)))
            ->orderBy('nama')
            ->get(['id_user', 'nama']);

        $supir = Supir::where('id_tenant', $t)
            ->where(fn ($q) => $q->where('status', '!=', 'nonaktif')->when($honor?->id_supir, fn ($qq) => $qq->orWhere('id_supir', $honor->id_supir)))
            ->orderBy('nama_supir')
            ->get(['id_supir', 'nama_supir']);

        return compact('staff', 'supir');
    }

    /** Validasi form dan ubah menjadi kolom tabel (termasuk total dan salinan nama penerima). */
    private function dataTervalidasi(Request $request): array
    {
        $v = $request->validate([
            'penerima' => ['required', 'regex:/^(staff|supir):[0-9]+$/'],
            'jenis' => ['required', 'in:honor,gaji'],
            'periode_bulan' => ['required', 'integer', 'between:1,12'],
            'periode_tahun' => ['required', 'integer', 'between:2000,2100'],
            'gaji_pokok' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'tunjangan' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'potongan' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status' => ['required', 'in:belum_dibayar,dibayar'],
            'tanggal_bayar' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], Validasi::pesan(), self::ATRIBUT);

        [$tipe, $idPenerima] = explode(':', $v['penerima']);
        $idPenerima = (int) $idPenerima;
        $t = $this->idTenant();

        // Penerima wajib milik mitra yang sedang login.
        if ($tipe === 'staff') {
            $orang = User::where('id_tenant', $t)->where('role', User::ROLE_STAFF)->find($idPenerima);
            $nama = $orang?->nama;
        } else {
            $orang = Supir::where('id_tenant', $t)->find($idPenerima);
            $nama = $orang?->nama_supir;
        }

        if (! $orang) {
            throw ValidationException::withMessages(['penerima' => 'Penerima tidak valid.']);
        }

        $pokok = (float) $v['gaji_pokok'];
        $tunjangan = (float) ($v['tunjangan'] ?? 0);
        $potongan = (float) ($v['potongan'] ?? 0);
        $total = $pokok + $tunjangan - $potongan;

        if ($total < 0) {
            throw ValidationException::withMessages(['potongan' => 'Potongan tidak boleh melebihi gaji pokok + tunjangan.']);
        }

        $dibayar = $v['status'] === 'dibayar';

        return [
            'jenis_penerima' => $tipe,
            'id_user' => $tipe === 'staff' ? $idPenerima : null,
            'id_supir' => $tipe === 'supir' ? $idPenerima : null,
            'nama_penerima' => $nama,
            'jenis' => $v['jenis'],
            'periode_bulan' => (int) $v['periode_bulan'],
            'periode_tahun' => (int) $v['periode_tahun'],
            'gaji_pokok' => $pokok,
            'tunjangan' => $tunjangan,
            'potongan' => $potongan,
            'total' => $total,
            'status' => $v['status'],
            'tanggal_bayar' => $dibayar ? ($v['tanggal_bayar'] ?? now()->toDateString()) : null,
            'catatan' => $v['catatan'] ?? null,
        ];
    }
}
