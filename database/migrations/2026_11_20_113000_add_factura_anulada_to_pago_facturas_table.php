<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pago_facturas') && !Schema::hasColumn('pago_facturas', 'factura_anulada')) {
            Schema::table('pago_facturas', function (Blueprint $table) {
                $table->boolean('factura_anulada')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pago_facturas') && Schema::hasColumn('pago_facturas', 'factura_anulada')) {
            Schema::table('pago_facturas', function (Blueprint $table) {
                $table->dropColumn('factura_anulada');
            });
        }
    }
};
