<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use App\Models\Pelanggan;
use App\Models\Pemesanan;
use App\Models\Supir;
use App\Notifications\BookingReceived;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Pengajuan booking pelanggan.
 *
 * Dokumen identitas disimpan pada disk private (storage/app), bukan public.
 * Pembayaran tidak dibuat pada tahap ini; booking menunggu keputusan mitra.
 */
class BookingController extends Controller
{
    private const STATUS_MENAHAN = ['menunggu', 'dikonfirmasi', 'berjalan'];

    public function store(Request $request, int $id)
    {
        $mobil = Mobil::with('tenant')
            ->whereIn('status', ['tersedia', 'disewa'])
            ->whereHas('tenant', fn ($q) => $q->where('status', 'aktif'))
            ->findOrFail($id);

        $pelangganLama = Pelanggan::where('id_tenant', $mobil->id_tenant)
            ->where('id_user', auth()->id())
            ->first();

        // Sewa dengan supir: SIM pelanggan opsional. Sewa lepas kunci: SIM wajib.
        $lepasKunci = ! $request->filled('id_supir');

        $diantar = $request->input('metode_pengambilan') === Pemesanan::DIANTAR;

        $rules = [
            'metode_pengambilan' => ['required', Rule::in(array_keys(Pemesanan::METODE))],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            // Diantar: alamat pengantaran wajib. Ambil di rental: diisi otomatis dengan alamat rental.
            'lokasi_jemput' => [Rule::requiredIf($diantar), 'nullable', 'string', 'max:255'],
            'lokasi_kembali' => ['nullable', 'string', 'max:255'],
            'id_supir' => ['nullable', 'integer'],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'telepon' => ['required', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:2000'],
            'no_sim' => [Rule::requiredIf($lepasKunci), 'nullable', 'string', 'max:30'],
            'foto_ktp' => [$pelangganLama?->foto_ktp ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'foto_sim' => [
                Rule::requiredIf($lepasKunci && ! $pelangganLama?->foto_sim),
                'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120',
            ],
        ];

        $data = $request->validate($rules, [
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'metode_pengambilan.required' => 'Pilih metode pengambilan: ambil di rental atau diantar.',
            'metode_pengambilan.in' => 'Metode pengambilan tidak valid.',
            'lokasi_jemput.required' => 'Alamat pengantaran wajib diisi jika memilih diantar.',
            'no_sim.required' => 'Nomor SIM wajib diisi untuk sewa tanpa supir (lepas kunci).',
            'foto_ktp.required' => 'Silakan unggah foto atau scan KTP.',
            'foto_sim.required' => 'Foto atau scan SIM wajib diunggah untuk sewa tanpa supir (lepas kunci).',
            'foto_ktp.mimes' => 'File KTP harus berupa JPG, PNG, atau PDF.',
            'foto_sim.mimes' => 'File SIM harus berupa JPG, PNG, atau PDF.',
            'foto_ktp.max' => 'Ukuran file KTP maksimal 5 MB.',
            'foto_sim.max' => 'Ukuran file SIM maksimal 5 MB.',
        ]);

        if (! empty($data['id_supir'])) {
            $supirValid = Supir::where('id_supir', $data['id_supir'])
                ->where('id_tenant', $mobil->id_tenant)
                ->where('status', 'tersedia')
                ->exists();

            if (! $supirValid) {
                throw ValidationException::withMessages([
                    'id_supir' => 'Supir yang dipilih tidak tersedia untuk mobil ini.',
                ]);
            }
        }

        $mulai = Carbon::createFromFormat('Y-m-d', $data['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::createFromFormat('Y-m-d', $data['tanggal_selesai'])->endOfDay();
        $lamaHari = max(1, $mulai->copy()->diffInDays($selesai->copy()->startOfDay()));

        $fileBaru = [];

        try {
            if ($request->hasFile('foto_ktp')) {
                $fileBaru['foto_ktp'] = $request->file('foto_ktp')->store('identitas/ktp', 'local');
            }
            if ($request->hasFile('foto_sim')) {
                $fileBaru['foto_sim'] = $request->file('foto_sim')->store('identitas/sim', 'local');
            }

            $pemesanan = DB::transaction(function () use (
                $data, $mobil, $pelangganLama, $mulai, $selesai, $lamaHari, $fileBaru
            ) {
                // Kunci baris mobil agar dua request bersamaan tidak dapat
                // meloloskan pemeriksaan ketersediaan untuk unit yang sama.
                $unit = Mobil::where('id_mobil', $mobil->id_mobil)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($unit->status, ['tersedia', 'disewa'], true)
                    || $unit->tenant()->where('status', 'aktif')->doesntExist()) {
                    throw ValidationException::withMessages([
                        'tanggal_mulai' => 'Mobil ini sedang tidak dapat dipesan.',
                    ]);
                }

                $bentrok = Pemesanan::where('id_mobil', $unit->id_mobil)
                    ->whereIn('status', self::STATUS_MENAHAN)
                    ->where('tanggal_mulai', '<=', $selesai)
                    ->where('tanggal_selesai', '>=', $mulai)
                    ->exists();

                if ($bentrok) {
                    throw ValidationException::withMessages([
                        'tanggal_mulai' => 'Mobil sudah memiliki pesanan pada rentang tanggal tersebut. Silakan pilih tanggal lain.',
                    ]);
                }

                $idSupir = $data['id_supir'] ?? null;
                $tarifSupir = 0;

                if ($idSupir) {
                    $supir = Supir::where('id_supir', $idSupir)
                        ->where('id_tenant', $unit->id_tenant)
                        ->lockForUpdate()
                        ->first();

                    if (! $supir || $supir->status !== 'tersedia') {
                        throw ValidationException::withMessages([
                            'id_supir' => 'Supir yang dipilih sudah tidak tersedia.',
                        ]);
                    }

                    $supirBentrok = Pemesanan::where('id_supir', $idSupir)
                        ->whereIn('status', self::STATUS_MENAHAN)
                        ->where('tanggal_mulai', '<=', $selesai)
                        ->where('tanggal_selesai', '>=', $mulai)
                        ->exists();

                    if ($supirBentrok) {
                        throw ValidationException::withMessages([
                            'id_supir' => 'Supir sudah memiliki jadwal pada tanggal tersebut. Pilih supir lain atau lepas kunci.',
                        ]);
                    }

                    $tarifSupir = (float) $supir->tarif_per_hari;
                }

                // Ambil di rental: lokasi jemput = alamat rental, tanpa biaya antar.
                // Diantar: alamat dari pelanggan + biaya antar tetap milik mitra (disalin sebagai snapshot).
                $diantar = $data['metode_pengambilan'] === Pemesanan::DIANTAR;
                $lokasiJemput = $diantar ? $data['lokasi_jemput'] : ($unit->tenant->alamat ?: null);
                $biayaAntar = $diantar ? (float) $unit->tenant->biaya_antar : 0.0;

                $pelanggan = Pelanggan::updateOrCreate(
                    [
                        'id_tenant' => $unit->id_tenant,
                        'id_user' => auth()->id(),
                    ],
                    [
                        'nama_lengkap' => $data['nama_lengkap'],
                        'telepon' => $data['telepon'],
                        'alamat' => $data['alamat'] ?? null,
                        // Dengan supir, SIM boleh kosong; jangan menimpa SIM lama dengan kosong.
                        'no_sim' => $data['no_sim'] ?? $pelangganLama?->no_sim,
                        'foto_ktp' => $fileBaru['foto_ktp'] ?? $pelangganLama?->foto_ktp,
                        'foto_sim' => $fileBaru['foto_sim'] ?? $pelangganLama?->foto_sim,
                    ]
                );

                $kode = 'PSN-' . now()->format('ymd') . '-' . Str::upper(Str::random(5));
                while (Pemesanan::where('kode_pemesanan', $kode)->exists()) {
                    $kode = 'PSN-' . now()->format('ymd') . '-' . Str::upper(Str::random(5));
                }

                return Pemesanan::create([
                    'id_tenant' => $unit->id_tenant,
                    'id_pelanggan' => $pelanggan->id_pelanggan,
                    'id_mobil' => $unit->id_mobil,
                    'id_supir' => $idSupir,
                    'id_staff' => null,
                    'kode_pemesanan' => $kode,
                    'tanggal_pesan' => now(),
                    'tanggal_mulai' => $mulai,
                    'tanggal_selesai' => $selesai,
                    'metode_pengambilan' => $data['metode_pengambilan'],
                    'lokasi_jemput' => $lokasiJemput,
                    'lokasi_kembali' => $data['lokasi_kembali'] ?? null,
                    'biaya_antar' => $biayaAntar,
                    'lama_sewa_hari' => $lamaHari,
                    // Biaya antar dikenakan sekali per pesanan, bukan per hari.
                    'total_biaya' => ((float) $unit->harga_per_hari + $tarifSupir) * $lamaHari + $biayaAntar,
                    'status' => 'menunggu',
                ]);
            });
        } catch (Throwable $e) {
            foreach ($fileBaru as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        $penerima = $pemesanan->tenant->users()
            ->whereIn('role', ['admin_rental', 'staff'])
            ->where('is_active', true)
            ->get();

        if ($penerima->isNotEmpty()) {
            try {
                Notification::send($penerima, new BookingReceived($pemesanan));
            } catch (Throwable $e) {
                // Jangan menggagalkan booking yang sudah tersimpan jika kanal notifikasi bermasalah.
                Log::error('Gagal mengirim notifikasi booking kepada mitra.', [
                    'booking_id' => $pemesanan->id_pemesanan,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return redirect()
            ->route('pesanan.show', $pemesanan->kode_pemesanan)
            ->with('success', 'Pengajuan booking berhasil dikirim. Mitra akan meninjau pesanan Anda.');
    }
}
