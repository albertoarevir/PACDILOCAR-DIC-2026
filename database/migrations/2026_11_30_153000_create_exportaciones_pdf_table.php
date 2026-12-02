<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exportaciones_pdf')) {
            Schema::create('exportaciones_pdf', function (Blueprint $table) {
                $table->id();
                $table->string('folio', 40)->unique();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('usuario_nombre', 150);
                $table->string('rut_filtro', 20)->nullable();
                $table->string('estado_filtro', 60)->nullable();
                $table->unsignedInteger('total_facturas')->default(0);
                $table->decimal('monto_total', 15, 2)->default(0);
                $table->string('archivo_pdf', 255);
                $table->string('ip', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();

                $table->index('user_id');
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exportaciones_pdf');
    }
};
