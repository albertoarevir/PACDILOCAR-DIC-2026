<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ampliar tabla existente pago_facturas con columnas de trazabilidad y estado financiero
        if (Schema::hasTable('pago_facturas')) {
            Schema::table('pago_facturas', function (Blueprint $table) {
                if (!Schema::hasColumn('pago_facturas', 'usuario_registro')) {
                    $table->unsignedBigInteger('usuario_registro')->nullable()->after('monto_factura');
                }
                if (!Schema::hasColumn('pago_facturas', 'estado_finanzas')) {
                    $table->string('estado_finanzas', 40)->default('PENDIENTE DE REVISION')->after('usuario_registro');
                }
                if (!Schema::hasColumn('pago_facturas', 'motivo_devolucion')) {
                    $table->text('motivo_devolucion')->nullable()->after('estado_finanzas');
                }
                if (!Schema::hasColumn('pago_facturas', 'fecha_devolucion')) {
                    $table->timestamp('fecha_devolucion')->nullable()->after('motivo_devolucion');
                }
                if (!Schema::hasColumn('pago_facturas', 'fecha_ultima_gestion')) {
                    $table->timestamp('fecha_ultima_gestion')->nullable()->after('fecha_devolucion');
                }
                if (!Schema::hasColumn('pago_facturas', 'usuario_ultima_gestion')) {
                    $table->unsignedBigInteger('usuario_ultima_gestion')->nullable()->after('fecha_ultima_gestion');
                }
            });
        }

        // 2. Crear tabla pagos_finanzas (relación 1 a 1 con pago_facturas mediante UNIQUE)
        if (!Schema::hasTable('pagos_finanzas')) {
            Schema::create('pagos_finanzas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('factura_pago_id')->unique();
                $table->unsignedBigInteger('orden_id');
                $table->date('fecha_pago_factura');
                $table->boolean('factoring')->default(false);
                $table->string('rut_factoring', 20)->nullable();
                $table->string('nombre_factoring', 255)->nullable();
                $table->date('fecha_factoring')->nullable();
                $table->date('fecha_pago_banco')->nullable();
                $table->text('observaciones')->nullable();
                $table->unsignedBigInteger('usuario_pago')->nullable();
                $table->timestamps();

                $table->foreign('factura_pago_id')
                    ->references('id_pago')
                    ->on('pago_facturas')
                    ->onDelete('restrict');

                $table->foreign('orden_id')
                    ->references('id')
                    ->on('ordens')
                    ->onDelete('cascade');
            });
        }

        // 3. Crear tabla seguimiento_facturas (historial inmutable de movimientos)
        if (!Schema::hasTable('seguimiento_facturas')) {
            Schema::create('seguimiento_facturas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('factura_pago_id');
                $table->unsignedBigInteger('orden_id');
                $table->string('estado_anterior', 40)->nullable();
                $table->string('estado_nuevo', 40);
                $table->text('motivo')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamp('fecha_movimiento');
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->timestamps();

                $table->foreign('factura_pago_id')
                    ->references('id_pago')
                    ->on('pago_facturas')
                    ->onDelete('cascade');

                $table->foreign('orden_id')
                    ->references('id')
                    ->on('ordens')
                    ->onDelete('cascade');
            });
        }

        // 4. Crear permisos y roles del Departamento Finanzas L.8
        $permisosFinanzas = [
            'MENU FACTURAS A PAGO',
            'GESTIONAR FACTURAS FINANZAS',
            'EDITAR FECHA DEVOLUCION FACTURA',
            'REGISTRAR PAGO FACTURA',
        ];

        foreach ($permisosFinanzas as $permisoNombre) {
            Permission::firstOrCreate(['name' => $permisoNombre, 'guard_name' => 'web']);
        }

        $rolesFinanzas = [
            'JEFE FINANZAS' => [
                'MENU FACTURAS A PAGO',
                'GESTIONAR FACTURAS FINANZAS',
                'EDITAR FECHA DEVOLUCION FACTURA',
                'REGISTRAR PAGO FACTURA',
            ],
            'REVISOR' => [
                'MENU FACTURAS A PAGO',
                'GESTIONAR FACTURAS FINANZAS',
            ],
            'OFICINA DE PARTES' => [
                'MENU FACTURAS A PAGO',
            ],
            'OFICINA PROCESOS Y RIESGOS' => [
                'MENU FACTURAS A PAGO',
                'GESTIONAR FACTURAS FINANZAS',
            ],
            'OFICINA PAGO DE FACTURA' => [
                'MENU FACTURAS A PAGO',
                'REGISTRAR PAGO FACTURA',
            ],
            'ADMINISTRADOR' => [
                'MENU FACTURAS A PAGO',
                'GESTIONAR FACTURAS FINANZAS',
                'EDITAR FECHA DEVOLUCION FACTURA',
                'REGISTRAR PAGO FACTURA',
            ],
        ];

        foreach ($rolesFinanzas as $rolNombre => $permisosRol) {
            $rol = Role::firstOrCreate(['name' => $rolNombre, 'guard_name' => 'web']);
            foreach ($permisosRol as $pNombre) {
                if (!$rol->hasPermissionTo($pNombre)) {
                    $rol->givePermissionTo($pNombre);
                }
            }
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seguimiento_facturas');
        Schema::dropIfExists('pagos_finanzas');
    }
};
