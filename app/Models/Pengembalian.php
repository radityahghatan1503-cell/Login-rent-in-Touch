<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengembalian extends Model
{
    /** Pilihan kondisi yang dapat dipilih mitra saat menyelesaikan sewa. */
    public const KONDISI = [
        'baik' => 'Baik',
        'lecet_ringan' => 'Lecet ringan',
        'rusak_ringan' => 'Rusak ringan',
        'rusak_berat' => 'Rusak berat',
    ];

    /** Nilai lama dari data awal; tetap dikenali saat ditampilkan. */
    private const KONDISI_LAMA = [
        'lecet' => 'Lecet',
        'rusak' => 'Rusak',
    ];

    protected $table = 'tb_pengembalian';

    protected $primaryKey = 'id_pengembalian';

    public $timestamps = false;

    protected $fillable = [
        'id_tenant',
        'id_pemesanan',
        'tanggal_kembali',
        'kondisi_mobil',
        'keterlambatan_jam',
        'denda',
        'catatan',
    ];

    protected $casts = [
        'tanggal_kembali' => 'datetime',
        'denda' => 'float',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'id_tenant', 'id_tenant');
    }

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function kondisiLabel(): string
    {
        return (self::KONDISI + self::KONDISI_LAMA)[$this->kondisi_mobil] ?? ucfirst(str_replace('_', ' ', (string) $this->kondisi_mobil));
    }
}
