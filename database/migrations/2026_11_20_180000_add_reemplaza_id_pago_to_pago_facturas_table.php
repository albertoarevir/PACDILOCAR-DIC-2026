<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pago_facturas') && !Schema::hasColumn('pago_facturas', 'reemplaza_id_pago')) {
            Schema::table('pago_facturas', function (Blueprint $table) {
                $table->unsignedBigInteger('reemplaza_id_pago')->nullable();
                $table->foreign('reemplaza_id_pago')
                    ->references('id_pago')
                    ->on('pago_facturas')
                    ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pago_facturas') && Schema::hasColumn('pago_facturas', 'reemplaza_id_pago')) {
            Schema::table('pago_facturas', function (Blueprint $table) {
                $table->dropForeign(['reemplaza_id_pago']);
                $table->dropColumn('reemplaza_id_pago');
            });
        }
    }
};
