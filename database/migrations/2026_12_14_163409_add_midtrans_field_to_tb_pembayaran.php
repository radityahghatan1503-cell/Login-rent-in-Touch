
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_pembayaran', function (Blueprint $table) {

            $table->string('gateway_order_id', 100)
                ->nullable()
                ->unique();

            $table->text('snap_token')
                ->nullable();

            $table->string('transaction_id', 100)
                ->nullable();

            $table->string('payment_type', 50)
                ->nullable();

            $table->string('transaction_status', 50)
                ->nullable();

            $table->dateTime('expired_at')
                ->nullable();

            $table->dateTime('paid_at')
                ->nullable();

        });
    }

    public function down(): void
    {
        Schema::table('tb_pembayaran', function (Blueprint $table) {

            $table->dropUnique(['gateway_order_id']);

            $table->dropColumn([
                'gateway_order_id',
                'snap_token',
                'transaction_id',
                'payment_type',
                'transaction_status',
                'expired_at',
                'paid_at',
            ]);

        });
    }
};
