<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah keterangan mobil: cc, pajak_mobil, harga_mobil, dan dp_persen.
 *
 * - pajak_mobil : tanggal jatuh tempo pajak kendaraan.
 * - harga_mobil : nilai/harga kendaraan (BUKAN harga sewa; harga sewa = harga_per_hari).
 * - dp_persen   : persentase DP (0-100) dari total sewa, ditampilkan ke pelanggan.
 *
 * Tabel tb_mobil dibuat dari SQL ERD, jadi tiap kolom dicek dulu agar aman dijalankan ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_mobil')) {
            return;
        }

        Schema::table('tb_mobil', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_mobil', 'cc')) {
                $table->unsignedSmallInteger('cc')->nullable();
            }
            if (! Schema::hasColumn('tb_mobil', 'pajak_mobil')) {
                $table->date('pajak_mobil')->nullable();
            }
            if (! Schema::hasColumn('tb_mobil', 'harga_mobil')) {
                $table->decimal('harga_mobil', 15, 2)->nullable();
            }
            if (! Schema::hasColumn('tb_mobil', 'dp_persen')) {
                $table->unsignedTinyInteger('dp_persen')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Tidak menghapus kolom agar data mobil tidak hilang saat rollback kode aplikasi
        // (pola yang sama dengan migrasi lain di proyek ini).
    }
};
