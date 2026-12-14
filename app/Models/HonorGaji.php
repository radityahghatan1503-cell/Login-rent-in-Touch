<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan honor/gaji staff dan supir milik satu mitra (tabel tb_honor_gaji). */
class HonorGaji extends Model
{
    protected $table = 'tb_honor_gaji';

    protected $primaryKey = 'id_honor';

    protected $fillable = [
        'id_tenant',
        'id_user',
        'id_supir',
        'jenis_penerima',
        'nama_penerima',
        'jenis',
        'periode_bulan',
        'periode_tahun',
        'gaji_pokok',
        'tunjangan',
        'potongan',
        'total',
        'status',
        'tanggal_bayar',
        'catatan',
    ];

    protected $casts = [
        'gaji_pokok' => 'float',
        'tunjangan' => 'float',
        'potongan' => 'float',
        'total' => 'float',
        'periode_bulan' => 'integer',
        'periode_tahun' => 'integer',
        'tanggal_bayar' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function supir()
    {
        return $this->belongsTo(Supir::class, 'id_supir', 'id_supir');
    }

    public function sudahDibayar(): bool
    {
        return $this->status === 'dibayar';
    }
}
