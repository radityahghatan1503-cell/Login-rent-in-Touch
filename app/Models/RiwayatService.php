<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan servis satu mobil (tabel riwayat_service). */
class RiwayatService extends Model
{
    protected $table = 'riwayat_service';

    protected $primaryKey = 'id_service';

    protected $fillable = [
        'id_tenant',
        'id_mobil',
        'tanggal_service',
        'jenis_service',
        'deskripsi',
        'bengkel',
        'kilometer',
        'biaya',
    ];

    protected $casts = [
        'tanggal_service' => 'date',
        'kilometer' => 'integer',
        'biaya' => 'float',
    ];

    public function mobil()
    {
        return $this->belongsTo(Mobil::class, 'id_mobil', 'id_mobil');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'id_tenant', 'id_tenant');
    }
}
