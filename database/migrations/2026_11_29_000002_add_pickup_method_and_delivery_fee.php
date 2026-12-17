<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Biaya antar tetap per mitra (diisi mitra). 0 = antar gratis.
        if (Schema::hasTable('tb_tenant') && ! Schema::hasColumn('tb_tenant', 'biaya_antar')) {
            Schema::table('tb_tenant', function (Blueprint $table) {
                $table->decimal('biaya_antar', 12, 2)->default(0);
            });
        }

        if (Schema::hasTable('tb_pemesanan')) {
            // Pesanan lama dibiarkan NULL (belum mencatat metode pengambilan).
            if (! Schema::hasColumn('tb_pemesanan', 'metode_pengambilan')) {
                Schema::table('tb_pemesanan', function (Blueprint $table) {
                    $table->enum('metode_pengambilan', ['ambil_di_rental', 'diantar'])->nullable();
                });
            }

            // Snapshot biaya antar saat pesanan dibuat, agar perubahan tarif mitra tidak mengubah pesanan lama.
            if (! Schema::hasColumn('tb_pemesanan', 'biaya_antar')) {
                Schema::table('tb_pemesanan', function (Blueprint $table) {
                    $table->decimal('biaya_antar', 12, 2)->default(0);
                });
            }
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom agar data pesanan tidak hilang saat rollback kode aplikasi.
    }
};
