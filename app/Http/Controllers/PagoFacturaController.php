<?php

namespace App\Http\Controllers;

use App\Exports\OficiosFinanzasExport;
use App\Models\Bitacora;
use App\Models\Departamento;
use App\Models\ExportacionPdf;
use App\Models\Modalidad;
use App\Models\Orden;
use App\Models\PagoFactura;
use App\Models\PagoFinanza;
use App\Models\SeguimientoFactura;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PagoFacturaController extends Controller
{
    /**
     * Garantiza que las columnas de pago_facturas, las tablas pagos_finanzas y seguimiento_facturas,
     * y los roles/permisos del Departamento de Finanzas (L.8) existan en la base de datos.
     */
    public static function asegurarEstructuraFinanzas(): void
    {
        if (Schema::hasTable('pago_facturas')) {
            Schema::table('pago_facturas', function (Blueprint $table) {
                if (!Schema::hasColumn('pago_facturas', 'usuario_registro')) {
                    $table->unsignedBigInteger('usuario_registro')->nullable();
                }
                if (!Schema::hasColumn('pago_facturas', 'estado_finanzas')) {
                    $table->string('estado_finanzas', 40)->default(PagoFactura::ESTADO_PENDIENTE);
                }
                if (!Schema::hasColumn('pago_facturas', 'motivo_devolucion')) {
                    $table->text('motivo_devolucion')->nullable();
                }
                if (!Schema::hasColumn('pago_facturas', 'fecha_devolucion')) {
                    $table->timestamp('fecha_devolucion')->nullable();
                }
                if (!Schema::hasColumn('pago_facturas', 'fecha_ultima_gestion')) {
                    $table->timestamp('fecha_ultima_gestion')->nullable();
                }
                if (!Schema::hasColumn('pago_facturas', 'usuario_ultima_gestion')) {
                    $table->unsignedBigInteger('usuario_ultima_gestion')->nullable();
                }
                if (!Schema::hasColumn('pago_facturas', 'factura_anulada')) {
                    $table->boolean('factura_anulada')->default(false);
                }
                if (!Schema::hasColumn('pago_facturas', 'reemplaza_id_pago')) {
                    $table->unsignedBigInteger('reemplaza_id_pago')->nullable();
                }
            });

            DB::table('pago_facturas')
                ->whereNull('estado_finanzas')
                ->orWhere('estado_finanzas', '')
                ->update(['estado_finanzas' => PagoFactura::ESTADO_PENDIENTE]);
        }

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
                $table->string('numero_transferencia', 100)->nullable();
                $table->string('numero_nomina', 100)->nullable();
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
        } else {
            Schema::table('pagos_finanzas', function (Blueprint $table) {
                if (!Schema::hasColumn('pagos_finanzas', 'numero_transferencia')) {
                    $table->string('numero_transferencia', 100)->nullable();
                }
                if (!Schema::hasColumn('pagos_finanzas', 'numero_nomina')) {
                    $table->string('numero_nomina', 100)->nullable();
                }
            });
        }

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

        // Asegurar permisos y roles del Departamento Finanzas L.8
        $permisosFinanzas = [
            'MENU FACTURAS A PAGO',
            'GESTIONAR FACTURAS FINANZAS',
            'EDITAR FECHA DEVOLUCION FACTURA',
            'REGISTRAR PAGO FACTURA',
        ];

        $huboCambioPermisos = false;
        foreach ($permisosFinanzas as $permisoNombre) {
            $perm = Permission::where('name', $permisoNombre)->where('guard_name', 'web')->first();
            if (!$perm) {
                Permission::create(['name' => $permisoNombre, 'guard_name' => 'web']);
                $huboCambioPermisos = true;
            }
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
            'OFICINA TESORERÍA' => [
                'MENU FACTURAS A PAGO',
                'REGISTRAR PAGO FACTURA',
            ],
            'OFICINA TESORERIA' => [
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
                    $huboCambioPermisos = true;
                }
            }
        }

        if ($huboCambioPermisos) {
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }

    /**
     * Construye la consulta base de pago_facturas con sus joins y aplica los filtros activos.
     */
    private function construirQueryFiltrada(?Request $request = null)
    {
        $query = DB::table('pago_facturas as pf')
            ->leftJoin('pacs as p', 'pf.id_proyecto', '=', 'p.id')
            ->leftJoin('departamentos as d', 'p.departamento_id', '=', 'd.id')
            ->leftJoin('modalidads as m', 'pf.id_licitacion', '=', 'm.id')
            ->leftJoin('ordens as o', 'pf.id_orden_compra', '=', 'o.id');

        if (!$request) {
            return $query;
        }

        if ($request->filled('anio')) {
            $query->whereYear('pf.fecha_oficio', (int) $request->input('anio'));
        }

        if ($request->filled('mes')) {
            $query->whereMonth('pf.fecha_oficio', (int) $request->input('mes'));
        }

        if ($request->filled('departamento_id')) {
            $query->where('p.departamento_id', (int) $request->input('departamento_id'));
        }

        if ($request->filled('orden_compra')) {
            $ocFiltro = strtoupper(trim((string) $request->input('orden_compra')));
            $query->where(function ($q) use ($ocFiltro) {
                $q->whereRaw("UPPER(COALESCE(o.numero, '')) LIKE ?", ['%' . $ocFiltro . '%'])
                  ->orWhereRaw('CAST(pf.id_orden_compra AS TEXT) LIKE ?', ['%' . $ocFiltro . '%']);
            });
        }

        if ($request->filled('numero_oficio')) {
            $numOficio = strtoupper(trim((string) $request->input('numero_oficio')));
            $query->whereRaw('UPPER(pf.numero_oficio) LIKE ?', ['%' . $numOficio . '%']);
        }

        if ($request->filled('numero_factura')) {
            $numFactura = strtoupper(trim((string) $request->input('numero_factura')));
            $query->whereRaw("UPPER(TRIM(COALESCE(pf.numero_factura, ''))) = ?", [$numFactura]);
        }

        if ($request->filled('tipo_documento_id')) {
            $query->where('pf.tipo_documento_id', (int) $request->input('tipo_documento_id'));
        }

        if ($request->filled('estado_finanzas')) {
            $estadoFiltro = $request->input('estado_finanzas');
            if ($estadoFiltro === PagoFactura::ESTADO_PENDIENTE) {
                $query->where(function ($q) {
                    $q->where('pf.estado_finanzas', PagoFactura::ESTADO_PENDIENTE)
                      ->orWhereNull('pf.estado_finanzas');
                });
            } else {
                $query->where('pf.estado_finanzas', $estadoFiltro);
            }
        }

        return $query;
    }

    /**
     * Calcula los contadores de las tarjetas superiores considerando los filtros activos.
     */
    private function obtenerIndicadoresGlobales(?Request $request = null): array
    {
        $query = $this->construirQueryFiltrada($request ?: request());

        $resumen = $query->select(
            DB::raw('COUNT(pf.id_pago) as total_recibidas'),
            DB::raw("COALESCE(SUM(CASE WHEN COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') = 'PENDIENTE DE REVISION' THEN 1 ELSE 0 END), 0) as pendientes"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'REVISADO SIN OBSERVACIONES' THEN 1 ELSE 0 END), 0) as revisadas"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'REVISADO CON OBSERVACIONES' THEN 1 ELSE 0 END), 0) as revisadas_obs"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO ANTECEDENTES' THEN 1 ELSE 0 END), 0) as devueltas"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO OFICINA RIESGOS' THEN 1 ELSE 0 END), 0) as devueltas_riesgos"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'PAGO RECHAZADO' THEN 1 ELSE 0 END), 0) as rechazadas"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'PAGADO' THEN 1 ELSE 0 END), 0) as pagadas"),
            DB::raw('COALESCE(SUM(pf.monto_factura), 0) as monto_total_recibidas'),
            DB::raw("COALESCE(SUM(CASE WHEN COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') = 'PENDIENTE DE REVISION' THEN pf.monto_factura ELSE 0 END), 0) as monto_pendientes"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'REVISADO SIN OBSERVACIONES' THEN pf.monto_factura ELSE 0 END), 0) as monto_revisadas"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'REVISADO CON OBSERVACIONES' THEN pf.monto_factura ELSE 0 END), 0) as monto_revisadas_obs"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO ANTECEDENTES' THEN pf.monto_factura ELSE 0 END), 0) as monto_devueltas"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO OFICINA RIESGOS' THEN pf.monto_factura ELSE 0 END), 0) as monto_devueltas_riesgos"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'PAGO RECHAZADO' THEN pf.monto_factura ELSE 0 END), 0) as monto_rechazadas"),
            DB::raw("COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'PAGADO' THEN pf.monto_factura ELSE 0 END), 0) as monto_pagadas")
        )->first();

        return [
            'total_recibidas'         => (int) ($resumen->total_recibidas ?? 0),
            'pendientes'              => (int) ($resumen->pendientes ?? 0),
            'revisadas'               => (int) ($resumen->revisadas ?? 0),
            'revisadas_obs'           => (int) ($resumen->revisadas_obs ?? 0),
            'devueltas'               => (int) ($resumen->devueltas ?? 0),
            'devueltas_riesgos'       => (int) ($resumen->devueltas_riesgos ?? 0),
            'rechazadas'              => (int) ($resumen->rechazadas ?? 0),
            'pagadas'                 => (int) ($resumen->pagadas ?? 0),
            'monto_total_recibidas'   => '$ ' . number_format((float) ($resumen->monto_total_recibidas ?? 0), 0, ',', '.'),
            'monto_pendientes'        => '$ ' . number_format((float) ($resumen->monto_pendientes ?? 0), 0, ',', '.'),
            'monto_revisadas'         => '$ ' . number_format((float) ($resumen->monto_revisadas ?? 0), 0, ',', '.'),
            'monto_revisadas_obs'     => '$ ' . number_format((float) ($resumen->monto_revisadas_obs ?? 0), 0, ',', '.'),
            'monto_devueltas'         => '$ ' . number_format((float) ($resumen->monto_devueltas ?? 0), 0, ',', '.'),
            'monto_devueltas_riesgos' => '$ ' . number_format((float) ($resumen->monto_devueltas_riesgos ?? 0), 0, ',', '.'),
            'monto_rechazadas'        => '$ ' . number_format((float) ($resumen->monto_rechazadas ?? 0), 0, ',', '.'),
            'monto_pagadas'           => '$ ' . number_format((float) ($resumen->monto_pagadas ?? 0), 0, ',', '.'),
        ];
    }

    /**
     * Tercera Etapa: Listado general consolidado por oficio (máximo 10 registros por página).
     */
    public function index(Request $request)
    {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        try {
            \Illuminate\Support\Facades\Artisan::call('view:clear');
        } catch (\Throwable $e) {
            // Ignorar si no tiene permisos de escritura temporal
        }
        self::asegurarEstructuraFinanzas();

        $departamentos  = Departamento::orderBy('detalle')->get();
        $tiposDocumento = PagoFactura::TIPOS_DOCUMENTO;
        $estadosFiltro  = PagoFactura::ESTADOS_FINANZAS;
        $aniosDisponibles = DB::table('pago_facturas')
            ->whereNotNull('fecha_oficio')
            ->selectRaw('DISTINCT CAST(EXTRACT(YEAR FROM fecha_oficio) AS INTEGER) as anio')
            ->orderByDesc('anio')
            ->pluck('anio');
        if ($aniosDisponibles->isEmpty()) {
            $aniosDisponibles = collect([(int) date('Y')]);
        }
        $indicadores    = $this->obtenerIndicadoresGlobales($request);

        $query = $this->construirQueryFiltrada($request);

        // Consolidar un registro por oficio (sin duplicar filas cuando tiene múltiples O/C o facturas)
        $oficiosConsolidados = $query
            ->select(
                DB::raw('MIN(pf.id_pago) as id_oficio'),
                DB::raw("STRING_AGG(DISTINCT LPAD(CAST(pf.id_proyecto AS TEXT), 4, '0'), ', ') as proyectos_ids"),
                DB::raw("STRING_AGG(DISTINCT COALESCE(m.numero, CAST(pf.id_licitacion AS TEXT), 'S/L'), ', ') as licitaciones_numeros"),
                DB::raw("STRING_AGG(DISTINCT COALESCE(o.numero, CAST(pf.id_orden_compra AS TEXT)), ', ') as ordenes_numeros"),
                'p.departamento_id',
                DB::raw("COALESCE(d.detalle, 'Sin Departamento') as departamento_nombre"),
                'pf.numero_oficio',
                'pf.fecha_oficio',
                'pf.tipo_documento_id',
                DB::raw('MAX(pf.updated_at) as ultima_actualizacion'),
                DB::raw('COUNT(pf.id_pago) as total_facturas'),
                DB::raw("SUM(CASE WHEN COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') = 'PENDIENTE DE REVISION' THEN 1 ELSE 0 END) as facturas_pendientes"),
                DB::raw("SUM(CASE WHEN pf.estado_finanzas = 'REVISADO SIN OBSERVACIONES' THEN 1 ELSE 0 END) as facturas_revisadas"),
                DB::raw("SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO ANTECEDENTES' THEN 1 ELSE 0 END) as facturas_devueltas"),
                DB::raw("SUM(CASE WHEN pf.estado_finanzas = 'REVISADO CON OBSERVACIONES' THEN 1 ELSE 0 END) as facturas_revisadas_obs"),
                DB::raw("SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO OFICINA RIESGOS' THEN 1 ELSE 0 END) as facturas_devueltas_riesgos"),
                DB::raw("SUM(CASE WHEN pf.estado_finanzas = 'PAGO RECHAZADO' THEN 1 ELSE 0 END) as facturas_rechazadas"),
                DB::raw("SUM(CASE WHEN pf.estado_finanzas = 'PAGADO' THEN 1 ELSE 0 END) as facturas_pagadas"),
                DB::raw('SUM(pf.monto_factura) as monto_total_facturas')
            )
            ->groupBy(
                'p.departamento_id',
                'd.detalle',
                'pf.numero_oficio',
                'pf.fecha_oficio',
                'pf.tipo_documento_id'
            )
            ->orderByDesc(DB::raw('MAX(pf.updated_at)'))
            ->orderByDesc(DB::raw('MIN(pf.id_pago)'))
            ->paginate(10)
            ->withQueryString();

        return view('pago_factura.index', compact(
            'oficiosConsolidados',
            'departamentos',
            'tiposDocumento',
            'estadosFiltro',
            'aniosDisponibles',
            'indicadores'
        ));
    }

    /**
     * Exporta a Excel el detalle desglosado por factura (según filtros activos)
     * y el historial de seguimiento en una segunda hoja.
     */
    public function exportarExcel(Request $request)
    {
        self::asegurarEstructuraFinanzas();

        $idsOrdenados = $this->construirQueryFiltrada($request)
            ->orderByDesc('pf.updated_at')
            ->orderBy('pf.id_pago', 'asc')
            ->pluck('pf.id_pago');

        $facturas = collect();

        foreach ($idsOrdenados->chunk(500) as $loteIds) {
            $cargadas = PagoFactura::with([
                'pac.departamento',
                'pac.especie',
                'licitacion',
                'orden',
                'usuarioRegistro',
                'usuarioUltimaGestion',
                'pagoFinanza',
                'seguimientos.usuario',
            ])
                ->whereIn('id_pago', $loteIds->all())
                ->get()
                ->keyBy('id_pago');

            foreach ($loteIds as $idPago) {
                if ($cargadas->has($idPago)) {
                    $facturas->push($cargadas->get($idPago));
                }
            }
        }

        $nombreArchivo = 'REPORTE_FACTURAS_FINANZAS_' . Carbon::now()->format('Ymd_Hi') . '.xlsx';

        return Excel::download(new OficiosFinanzasExport($facturas), $nombreArchivo);
    }

    /**
     * Cuarta Etapa: Obtiene todas las facturas asociadas a un oficio para el modal
     * "GESTIÓN DE FACTURAS – DEPARTAMENTO DE FINANZAS".
     */
    public function obtenerFacturasOficio($id_oficio_ref)
    {
        self::asegurarEstructuraFinanzas();

        $facturaRef = PagoFactura::with('pac.departamento')->findOrFail($id_oficio_ref);
        $deptoId    = $facturaRef->pac?->departamento_id;

        $query = PagoFactura::with([
            'orden',
            'licitacion',
            'pac.departamento',
            'pagoFinanza.usuario.roles',
            'usuarioUltimaGestion',
            'usuarioRegistro',
            'seguimientos.usuario.roles',
        ])
            ->where('numero_oficio', $facturaRef->numero_oficio)
            ->whereDate('fecha_oficio', $facturaRef->fecha_oficio)
            ->where('tipo_documento_id', $facturaRef->tipo_documento_id);

        if ($deptoId !== null) {
            $query->whereHas('pac', function ($q) use ($deptoId) {
                $q->where('departamento_id', $deptoId);
            });
        }

        $req = request();
        if ($req->filled('orden_compra')) {
            $ocFiltro = strtoupper(trim((string) $req->input('orden_compra')));
            $query->where(function ($q) use ($ocFiltro) {
                $q->whereHas('orden', function ($oq) use ($ocFiltro) {
                    $oq->whereRaw("UPPER(COALESCE(numero, '')) LIKE ?", ['%' . $ocFiltro . '%']);
                })->orWhereRaw('CAST(id_orden_compra AS TEXT) LIKE ?', ['%' . $ocFiltro . '%']);
            });
        }

        if ($req->filled('numero_factura')) {
            $numFactFiltro = strtoupper(trim((string) $req->input('numero_factura')));
            $query->whereRaw("UPPER(TRIM(COALESCE(numero_factura, ''))) = ?", [$numFactFiltro]);
        }

        if ($req->isMethod('get') && $req->filled('estado_finanzas')) {
            $estadoFiltro = $req->input('estado_finanzas');
            if ($estadoFiltro === PagoFactura::ESTADO_PENDIENTE) {
                $query->where(function ($q) {
                    $q->where('estado_finanzas', PagoFactura::ESTADO_PENDIENTE)
                      ->orWhereNull('estado_finanzas');
                });
            } else {
                $query->where('estado_finanzas', $estadoFiltro);
            }
        }

        $facturas = $query->orderBy('id_pago', 'asc')->get();

        $facturasFormateadas = $facturas->map(function (PagoFactura $f) {
            return $this->formatearFacturaParaModal($f);
        });

        $montoTotalOficio = (float) $facturas->sum('monto_factura');
        $montoPagadoL8    = (float) $facturas->where('estado_finanzas', PagoFactura::ESTADO_PAGADO)->sum('monto_factura');
        $montoPorPagar    = max(0, $montoTotalOficio - $montoPagadoL8);
        $ultimaActOficio  = $facturas->max('updated_at');

        return response()->json([
            'ok'       => true,
            'cabecera' => [
                'id_oficio'                   => $facturaRef->id_pago,
                'departamento'                => $facturaRef->pac?->departamento?->detalle ?? 'Sin Departamento',
                'numero_oficio'               => $facturaRef->numero_oficio,
                'fecha_oficio'                => Carbon::parse($facturaRef->fecha_oficio)->format('d-m-Y'),
                'tipo_documento'              => $facturaRef->tipo_documento_nombre,
                'ultima_actualizacion_format' => $ultimaActOficio ? Carbon::parse($ultimaActOficio)->format('d-m-Y H:i') : '-',
                'total_facturas'         => $facturas->count(),
                'pendientes'             => $facturas->whereIn('estado_finanzas', [null, '', PagoFactura::ESTADO_PENDIENTE])->count(),
                'revisadas'              => $facturas->where('estado_finanzas', PagoFactura::ESTADO_REVISADO)->count(),
                'revisadas_obs'          => $facturas->where('estado_finanzas', PagoFactura::ESTADO_REVISADO_OBS)->count(),
                'devueltas'              => $facturas->where('estado_finanzas', PagoFactura::ESTADO_DEVUELTO)->count(),
                'devueltas_riesgos'      => $facturas->where('estado_finanzas', PagoFactura::ESTADO_DEVUELTO_RIESGOS)->count(),
                'rechazadas'             => $facturas->where('estado_finanzas', PagoFactura::ESTADO_PAGO_RECHAZADO)->count(),
                'pagadas'                => $facturas->where('estado_finanzas', PagoFactura::ESTADO_PAGADO)->count(),
                'monto_total_format'     => '$ ' . number_format($montoTotalOficio, 0, ',', '.'),
                'monto_pagado_format'    => '$ ' . number_format($montoPagadoL8, 0, ',', '.'),
                'monto_por_pagar_format' => '$ ' . number_format($montoPorPagar, 0, ',', '.'),
            ],
            'facturas'    => $facturasFormateadas,
            'indicadores' => $this->obtenerIndicadoresGlobales(),
        ]);
    }

    /**
     * Vista independiente para gestión de facturas mediante búsqueda por RUT de proveedor.
     */
    public function buscarPorRut()
    {
        self::asegurarEstructuraFinanzas();

        return view('pago_factura.buscar_rut');
    }

    /**
     * Consulta AJAX paginada (20 por página) de facturas, con filtro opcional por RUT normalizado y estado.
     * Reutiliza exactamente formatearFacturaParaModal() y las relaciones del modal original.
     */
    public function obtenerFacturasPorRut(Request $request)
    {
        self::asegurarEstructuraFinanzas();

        $rutInput       = trim((string) $request->input('rut_proveedor', ''));
        $rutNormalizado = '';
        $rutSinGuion    = '';

        if ($rutInput !== '') {
            $rutNormalizado = PagoFactura::normalizarRutConGuion($rutInput);
            if (!preg_match('/^[0-9]{7,9}-[0-9K]$/', $rutNormalizado)) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'El RUT ingresado no es válido. Ingrese un RUT completo con dígito verificador (Ej: 76123456-K o 76.123.456-K).',
                ], 422);
            }
            $rutSinGuion = str_replace('-', '', $rutNormalizado);
        }

        $estadoFiltro = trim((string) $request->input('estado_finanzas', $request->input('estado_filtro', '')));
        $fechaDesde   = trim((string) $request->input('fecha_desde', ''));
        $fechaHasta   = trim((string) $request->input('fecha_hasta', ''));

        if ($fechaDesde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
            return response()->json([
                'ok'      => false,
                'message' => 'El formato de "Fecha desde" no es válido.',
            ], 422);
        }
        if ($fechaHasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
            return response()->json([
                'ok'      => false,
                'message' => 'El formato de "Fecha hasta" no es válido.',
            ], 422);
        }
        if ($fechaDesde !== '' && $fechaHasta !== '' && $fechaDesde > $fechaHasta) {
            return response()->json([
                'ok'      => false,
                'message' => 'La "Fecha desde" no puede ser posterior a la "Fecha hasta".',
            ], 422);
        }

        $query = PagoFactura::with([
            'orden',
            'licitacion',
            'pac.departamento',
            'pagoFinanza.usuario.roles',
            'usuarioUltimaGestion',
            'usuarioRegistro',
            'seguimientos.usuario.roles',
        ]);

        if ($rutSinGuion !== '') {
            $query->whereRaw("REGEXP_REPLACE(UPPER(COALESCE(rut_proveedor, '')), '[^0-9K]', '', 'g') = ?", [$rutSinGuion]);
        }

        if ($estadoFiltro !== '') {
            if ($estadoFiltro === PagoFactura::ESTADO_PENDIENTE) {
                $query->where(function ($q) {
                    $q->where('estado_finanzas', PagoFactura::ESTADO_PENDIENTE)
                      ->orWhereNull('estado_finanzas');
                });
            } else {
                $query->where('estado_finanzas', $estadoFiltro);
            }
        }

        // Filtro por rango de fechas usando exactamente el mismo origen que "9. Fecha Última Gestión"
        if ($fechaDesde !== '') {
            $query->whereRaw('COALESCE(fecha_ultima_gestion, updated_at) >= ?', [$fechaDesde . ' 00:00:00']);
        }
        if ($fechaHasta !== '') {
            $query->whereRaw('COALESCE(fecha_ultima_gestion, updated_at) <= ?', [$fechaHasta . ' 23:59:59']);
        }

        // Totales agregados sobre todo el universo filtrado (antes de paginar)
        $resumenQuery = (clone $query)->toBase();
        $resumen = DB::query()
            ->fromSub($resumenQuery, 'sub_pf')
            ->selectRaw("
                COUNT(*) as total_facturas,
                COALESCE(SUM(monto_factura), 0) as monto_total,
                COALESCE(SUM(CASE WHEN estado_finanzas = ? THEN monto_factura ELSE 0 END), 0) as monto_pagado
            ", [PagoFactura::ESTADO_PAGADO])
            ->first();

        $montoTotal    = (float) ($resumen->monto_total ?? 0);
        $montoPagadoL8 = (float) ($resumen->monto_pagado ?? 0);
        $montoPorPagar = max(0, $montoTotal - $montoPagadoL8);

        if ($request->boolean('export_all')) {
            self::asegurarEstructuraExportacionesPdf();
            $todas = $query->orderByDesc('id_pago')->get();
            $facturasFormateadas = $todas->map(function (PagoFactura $f) {
                return $this->formatearFacturaParaModal($f);
            })->values();

            $siguienteId = ((int) ExportacionPdf::max('id')) + 1;
            $folioSugerido = 'EXP-' . date('Ymd') . '-' . str_pad((string) $siguienteId, 5, '0', STR_PAD_LEFT);

            return response()->json([
                'ok'       => true,
                'cabecera' => [
                    'folio_exportacion'      => $folioSugerido,
                    'rut_normalizado'        => $rutNormalizado,
                    'total_facturas'         => (int) ($resumen->total_facturas ?? 0),
                    'monto_total_raw'        => $montoTotal,
                    'monto_total_format'     => '$ ' . number_format($montoTotal, 0, ',', '.'),
                    'monto_pagado_format'    => '$ ' . number_format($montoPagadoL8, 0, ',', '.'),
                    'monto_por_pagar_format' => '$ ' . number_format($montoPorPagar, 0, ',', '.'),
                ],
                'facturas' => $facturasFormateadas,
            ]);
        }

        $paginadas = $query
            ->orderByDesc('id_pago')
            ->paginate(20);

        $facturasFormateadas = collect($paginadas->items())->map(function (PagoFactura $f) {
            return $this->formatearFacturaParaModal($f);
        })->values();

        return response()->json([
            'ok'       => true,
            'cabecera' => [
                'rut_normalizado'        => $rutNormalizado,
                'total_facturas'         => (int) ($resumen->total_facturas ?? 0),
                'monto_total_format'     => '$ ' . number_format($montoTotal, 0, ',', '.'),
                'monto_pagado_format'    => '$ ' . number_format($montoPagadoL8, 0, ',', '.'),
                'monto_por_pagar_format' => '$ ' . number_format($montoPorPagar, 0, ',', '.'),
            ],
            'paginacion' => [
                'current_page' => $paginadas->currentPage(),
                'last_page'    => $paginadas->lastPage(),
                'per_page'     => $paginadas->perPage(),
                'total'        => $paginadas->total(),
                'from'         => $paginadas->firstItem() ?? 0,
                'to'           => $paginadas->lastItem() ?? 0,
            ],
            'facturas' => $facturasFormateadas,
        ]);
    }

    /**
     * Formatea una instancia de PagoFactura con su pago e historial para el modal de Finanzas.
     */
    private function formatearFacturaParaModal(PagoFactura $f): array
    {
        $estado = $f->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;

        $pagoDetalle = null;
        if ($f->pagoFinanza) {
            $pf = $f->pagoFinanza;
            $pagoDetalle = [
                'fecha_pago_factura' => $pf->fecha_pago_factura ? Carbon::parse($pf->fecha_pago_factura)->format('d-m-Y') : '-',
                'factoring'          => $pf->factoring ? 'SI' : 'NO',
                'rut_factoring'      => $pf->rut_factoring ?: '-',
                'nombre_factoring'   => $pf->nombre_factoring ?: '-',
                'fecha_factoring'    => $pf->fecha_factoring ? Carbon::parse($pf->fecha_factoring)->format('d-m-Y') : '-',
                'fecha_pago_banco'     => $pf->fecha_pago_banco ? Carbon::parse($pf->fecha_pago_banco)->format('d-m-Y') : '-',
                'observaciones'        => $pf->observaciones ?: '-',
                'numero_transferencia' => $pf->numero_transferencia ?: '-',
                'numero_nomina'        => $pf->numero_nomina ?: '-',
                'usuario_pago'         => $pf->usuario?->name ?? 'Sistema',
            ];
        }

        $historial = $f->seguimientos->map(function (SeguimientoFactura $s) {
            $perfil = 'Sistema';
            if ($s->usuario) {
                $roles = $s->usuario->getRoleNames();
                $perfil = $roles->isNotEmpty() ? $roles->implode(', ') : 'Sin perfil';
            }

            return [
                'id'               => $s->id,
                'estado_anterior'  => $s->estado_anterior ?: 'SIN ESTADO',
                'estado_nuevo'     => $s->estado_nuevo,
                'motivo'           => $s->motivo ?: '',
                'observaciones'    => $s->observaciones ?: '',
                'fecha_movimiento' => $s->fecha_movimiento ? Carbon::parse($s->fecha_movimiento)->format('d-m-Y H:i:s') : '-',
                'usuario'          => $s->usuario?->name ?? 'Sistema',
                'perfil_usuario'   => $perfil,
            ];
        })->values();

        $ultimaDevolucionRiesgos = $f->seguimientos
            ->where('estado_nuevo', PagoFactura::ESTADO_DEVUELTO_RIESGOS)
            ->sortByDesc('id')
            ->first();

        $devolucionRiesgosDetalle = null;
        if ($ultimaDevolucionRiesgos) {
            $devolucionRiesgosDetalle = [
                'fecha_devolucion' => $ultimaDevolucionRiesgos->fecha_movimiento
                    ? Carbon::parse($ultimaDevolucionRiesgos->fecha_movimiento)->format('d-m-Y H:i')
                    : '-',
                'motivo'           => $ultimaDevolucionRiesgos->motivo ?: '-',
                'usuario'          => $ultimaDevolucionRiesgos->usuario?->name ?? 'Sistema',
            ];
        }

        $ultimaDevolucionDepto = $f->seguimientos
            ->where('estado_nuevo', PagoFactura::ESTADO_DEVUELTO)
            ->sortByDesc('id')
            ->first();

        $devolucionDeptoDetalle = null;
        if ($ultimaDevolucionDepto) {
            $devolucionDeptoDetalle = [
                'fecha_devolucion' => $ultimaDevolucionDepto->fecha_movimiento
                    ? Carbon::parse($ultimaDevolucionDepto->fecha_movimiento)->format('d-m-Y H:i')
                    : '-',
                'motivo'           => $ultimaDevolucionDepto->motivo ?: ($f->motivo_devolucion ?: '-'),
                'usuario'          => $ultimaDevolucionDepto->usuario?->name ?? 'Sistema',
            ];
        }

        $ultimaRevisadoObs = $f->seguimientos
            ->where('estado_nuevo', PagoFactura::ESTADO_REVISADO_OBS)
            ->sortByDesc('id')
            ->first();

        $revisadoObsDetalle = null;
        if ($ultimaRevisadoObs) {
            $revisadoObsDetalle = [
                'fecha_devolucion' => $ultimaRevisadoObs->fecha_movimiento
                    ? Carbon::parse($ultimaRevisadoObs->fecha_movimiento)->format('d-m-Y H:i')
                    : '-',
                'motivo'           => $ultimaRevisadoObs->motivo ?: ($f->motivo_devolucion ?: '-'),
                'usuario'          => $ultimaRevisadoObs->usuario?->name ?? 'Sistema',
            ];
        }

        return [
            'id_pago'                => $f->id_pago,
            'id_proyecto'            => str_pad((string) $f->id_proyecto, 4, '0', STR_PAD_LEFT),
            'numero_licitacion'      => $f->licitacion?->numero ?? 'S/L',
            'id_orden_compra'        => $f->id_orden_compra,
            'numero_orden_compra'    => $f->orden?->numero ?? (string) $f->id_orden_compra,
            'numero_factura'         => $f->numero_factura,
            'rut_proveedor'          => $f->rut_proveedor,
            'razon_social'           => $f->razon_social,
            'fecha_factura'          => $f->fecha_factura ? Carbon::parse($f->fecha_factura)->format('d-m-Y') : '-',
            'monto_factura_raw'      => (float) $f->monto_factura,
            'monto_factura_format'   => '$ ' . number_format((float) $f->monto_factura, 0, ',', '.'),
            'factura_anulada'        => (bool) $f->factura_anulada,
            'estado_finanzas'        => $estado,
            'estado_label'           => PagoFactura::ESTADOS_FINANZAS[$estado] ?? $estado,
            'motivo_devolucion'      => $f->motivo_devolucion ?: '',
            'fecha_devolucion'       => $f->fecha_devolucion ? Carbon::parse($f->fecha_devolucion)->format('d-m-Y H:i') : '',
            'fecha_ultima_gestion'   => $f->fecha_ultima_gestion
                ? Carbon::parse($f->fecha_ultima_gestion)->format('d-m-Y H:i')
                : ($f->updated_at ? Carbon::parse($f->updated_at)->format('d-m-Y H:i') : '-'),
            'usuario_ultima_gestion' => $f->usuarioUltimaGestion?->name ?? ($f->usuarioRegistro?->name ?? 'Remitente'),
            'pago_finanza'           => $pagoDetalle,
            'devolucion_riesgos'     => $devolucionRiesgosDetalle,
            'devolucion_depto'       => $devolucionDeptoDetalle,
            'revisado_obs'           => $revisadoObsDetalle,
            'historial'              => $historial,
        ];
    }

    /**
     * Retorna los códigos de estado de Finanzas que el usuario puede visualizar y asignar según su perfil.
     */
    public static function estadosPermitidosParaUsuario($user): array
    {
        if (!$user) {
            return [];
        }

        if ($user->hasRole('ADMINISTRADOR')) {
            return array_keys(PagoFactura::ESTADOS_FINANZAS);
        }

        if ($user->hasRole('JEFE FINANZAS')) {
            return array_values(array_diff(
                array_keys(PagoFactura::ESTADOS_FINANZAS),
                [PagoFactura::ESTADO_REVISADO_OBS]
            ));
        }

        $permitidos = [];

        if ($user->hasAnyRole(['OFICINA PROCESOS Y RIESGOS', 'OFICINA DE PROCESOS Y RIESGOS', 'REVISOR'])) {
            $permitidos = array_merge($permitidos, [
                PagoFactura::ESTADO_PENDIENTE,
                PagoFactura::ESTADO_REVISADO,
                PagoFactura::ESTADO_DEVUELTO,
            ]);
        }

        if ($user->hasAnyRole(['OFICINA PROCESOS Y RIESGOS', 'OFICINA DE PROCESOS Y RIESGOS'])) {
            $permitidos[] = PagoFactura::ESTADO_REVISADO_OBS;
        }

        if ($user->hasAnyRole(['OFICINA TESORERÍA', 'OFICINA TESORERIA', 'OFICINA PAGO DE FACTURA'])) {
            $permitidos = array_merge($permitidos, [
                PagoFactura::ESTADO_DEVUELTO_RIESGOS,
                PagoFactura::ESTADO_PAGO_RECHAZADO,
                PagoFactura::ESTADO_PAGADO,
            ]);
        }

        if (empty($permitidos)) {
            if ($user->can('GESTIONAR FACTURAS FINANZAS')) {
                $permitidos = array_merge($permitidos, [
                    PagoFactura::ESTADO_PENDIENTE,
                    PagoFactura::ESTADO_REVISADO,
                    PagoFactura::ESTADO_DEVUELTO,
                ]);
            }
            if ($user->can('REGISTRAR PAGO FACTURA')) {
                $permitidos = array_merge($permitidos, [
                    PagoFactura::ESTADO_DEVUELTO_RIESGOS,
                    PagoFactura::ESTADO_PAGO_RECHAZADO,
                    PagoFactura::ESTADO_PAGADO,
                ]);
            }
        }

        return array_values(array_unique($permitidos));
    }

    /**
     * Permiso para corregir (revertir) la condición de una factura PAGADA.
     */
    protected static function puedeCorregirPago($user): bool
    {
        return $user->can('REGISTRAR PAGO FACTURA')
            || $user->can('GESTIONAR FACTURAS FINANZAS')
            || $user->hasAnyRole(['ADMINISTRADOR', 'JEFE FINANZAS', 'OFICINA PAGO DE FACTURA', 'OFICINA TESORERÍA', 'OFICINA TESORERIA']);
    }

    /**
     * Etapa 5.1: Cambio de estado directo ("PENDIENTE DE REVISION", "REVISADO SIN OBSERVACIONES", "PAGO RECHAZADO").
     */
    public function actualizarEstadoRevision(Request $request, $id_pago)
    {
        self::asegurarEstructuraFinanzas();

        $user = auth()->user();

        $nuevoEstado = strtoupper(trim((string) $request->input('estado_finanzas', PagoFactura::ESTADO_REVISADO)));
        if (!in_array($nuevoEstado, [
            PagoFactura::ESTADO_REVISADO,
            PagoFactura::ESTADO_PENDIENTE,
            PagoFactura::ESTADO_PAGO_RECHAZADO,
        ], true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Estado de gestión no válido.',
            ], 422);
        }

        $permitidos = self::estadosPermitidosParaUsuario($user);
        if (!in_array($nuevoEstado, $permitidos, true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Su perfil de usuario no tiene permisos para asignar el estado seleccionado.',
            ], 403);
        }

        $factura = PagoFactura::findOrFail($id_pago);
        $estadoAnterior = $factura->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;
        $esCorreccionPago = ($estadoAnterior === PagoFactura::ESTADO_PAGADO);

        if ($esCorreccionPago && !self::puedeCorregirPago($user)) {
            return response()->json([
                'ok'      => false,
                'message' => 'No cuenta con permisos para modificar la condición de una factura PAGADA.',
            ], 403);
        }

        $motivoCorreccion = trim((string) $request->input('motivo_correccion'));
        if ($esCorreccionPago && $motivoCorreccion === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'Debe indicar el motivo de la corrección para modificar una factura PAGADA.',
            ], 422);
        }

        $ahora = Carbon::now();
        $revertirAnulacion = ($estadoAnterior === PagoFactura::ESTADO_DEVUELTO
            && $nuevoEstado === PagoFactura::ESTADO_PENDIENTE
            && (bool) $factura->factura_anulada);

        DB::transaction(function () use ($factura, $estadoAnterior, $nuevoEstado, $ahora, $user, $esCorreccionPago, $motivoCorreccion, $revertirAnulacion) {
            if ($esCorreccionPago) {
                // Anula el registro de pago para que deje de contabilizarse y pueda volver a pagarse
                PagoFinanza::where('factura_pago_id', $factura->id_pago)->delete();
            }

            $datosUpdate = [
                'estado_finanzas'        => $nuevoEstado,
                'fecha_ultima_gestion'   => $ahora,
                'usuario_ultima_gestion' => $user->id,
            ];
            if ($revertirAnulacion) {
                $datosUpdate['factura_anulada'] = false;
            }

            $factura->update($datosUpdate);

            if ($esCorreccionPago) {
                $observacion = "Corrección de condición: PAGADO → {$nuevoEstado}. Se anuló el registro de pago asociado.";
            } elseif ($nuevoEstado === PagoFactura::ESTADO_PAGO_RECHAZADO) {
                $observacion = 'Pago rechazado por Tesorería / Finanzas.';
            } else {
                $observacion = $nuevoEstado === PagoFactura::ESTADO_REVISADO
                    ? 'Factura revisada sin observaciones por Departamento de Finanzas (L.8).'
                    : 'Factura devuelta al estado Pendiente de Revisión.' . ($revertirAnulacion ? ' [Factura Anulada revertida a NO]' : '');
            }

            SeguimientoFactura::create([
                'factura_pago_id'  => $factura->id_pago,
                'orden_id'         => $factura->id_orden_compra,
                'estado_anterior'  => $estadoAnterior,
                'estado_nuevo'     => $nuevoEstado,
                'motivo'           => $esCorreccionPago ? $motivoCorreccion : null,
                'observaciones'    => $observacion,
                'fecha_movimiento' => $ahora,
                'usuario_id'       => $user->id,
            ]);

            Bitacora::create([
                'user_id'     => $user->id,
                'modulo'      => 'Facturas a Pago',
                'accion'      => $esCorreccionPago ? 'CORRECCION PAGO FACTURA' : 'REVISION FACTURA',
                'descripcion' => $esCorreccionPago
                    ? "Factura N° {$factura->numero_factura} (ID Pago {$factura->id_pago}, Oficio {$factura->numero_oficio}) corregida de PAGADO a {$nuevoEstado}. Motivo: {$motivoCorreccion}"
                    : "Factura N° {$factura->numero_factura} (ID Pago {$factura->id_pago}, Oficio {$factura->numero_oficio}) actualizada a {$nuevoEstado}",
                'ip'          => request()->ip(),
                'user_agent'  => request()->userAgent(),
            ]);
        });

        if ($request->boolean('modo_rut') || $request->filled('rut_filtro')) {
            $request->merge([
                'rut_proveedor'   => (string) $request->input('rut_filtro', ''),
                'estado_finanzas' => (string) $request->input('estado_filtro', ''),
                'fecha_desde'     => (string) $request->input('fecha_desde', ''),
                'fecha_hasta'     => (string) $request->input('fecha_hasta', ''),
            ]);
            return $this->obtenerFacturasPorRut($request);
        }

        return $this->obtenerFacturasOficio($factura->id_pago);
    }

    /**
     * Estado "REVISADO CON OBSERVACIONES" (exclusivo Oficina de Procesos y Riesgos).
     */
    public function revisarConObservaciones(Request $request, $id_pago)
    {
        self::asegurarEstructuraFinanzas();

        $user = auth()->user();
        if (!$user || !$user->hasAnyRole(['ADMINISTRADOR', 'OFICINA PROCESOS Y RIESGOS', 'OFICINA DE PROCESOS Y RIESGOS'])) {
            return response()->json([
                'ok'      => false,
                'message' => 'Esta opción es exclusiva de la Oficina de Procesos y Riesgos.',
            ], 403);
        }

        $observacion = trim((string) $request->input('motivo_devolucion', ''));
        if ($observacion === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'Debe ingresar las observaciones de la revisión.',
            ], 422);
        }

        $factura = PagoFactura::findOrFail($id_pago);
        $estadoAnterior = $factura->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;
        $esCorreccionPago = ($estadoAnterior === PagoFactura::ESTADO_PAGADO);

        if ($esCorreccionPago && !self::puedeCorregirPago($user)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Esta factura ya se encuentra PAGADA y no puede ser modificada por su perfil.',
            ], 403);
        }

        $ahora = Carbon::now();
        $puedeEditarFecha = $user->can('EDITAR FECHA DEVOLUCION FACTURA') || $user->hasAnyRole(['ADMINISTRADOR', 'JEFE FINANZAS']);
        $fechaInput = trim((string) $request->input('fecha_devolucion', ''));
        if ($puedeEditarFecha && $fechaInput !== '') {
            try {
                $fechaObs = Carbon::parse($fechaInput . ' ' . $ahora->format('H:i:s'));
            } catch (\Throwable $e) {
                $fechaObs = $ahora;
            }
        } else {
            $fechaObs = $ahora;
        }

        DB::transaction(function () use ($factura, $estadoAnterior, $observacion, $fechaObs, $ahora, $user, $esCorreccionPago) {
            if ($esCorreccionPago) {
                PagoFinanza::where('factura_pago_id', $factura->id_pago)->delete();
            }

            $factura->update([
                'estado_finanzas'        => PagoFactura::ESTADO_REVISADO_OBS,
                'motivo_devolucion'      => $observacion,
                'fecha_ultima_gestion'   => $ahora,
                'usuario_ultima_gestion' => $user->id,
            ]);

            SeguimientoFactura::create([
                'factura_pago_id'  => $factura->id_pago,
                'orden_id'         => $factura->id_orden_compra,
                'estado_anterior'  => $estadoAnterior,
                'estado_nuevo'     => PagoFactura::ESTADO_REVISADO_OBS,
                'motivo'           => $observacion,
                'observaciones'    => 'Factura revisada con observaciones por Oficina de Procesos y Riesgos.',
                'fecha_movimiento' => $fechaObs,
                'usuario_id'       => $user->id,
            ]);

            Bitacora::create([
                'user_id'     => $user->id,
                'modulo'      => 'Facturas a Pago',
                'accion'      => 'REVISADO CON OBSERVACIONES',
                'descripcion' => "Factura N° {$factura->numero_factura} (ID Pago {$factura->id_pago}, Oficio {$factura->numero_oficio}) marcada como Revisado con observaciones. Observación: {$observacion}",
                'ip'          => request()->ip(),
                'user_agent'  => request()->userAgent(),
            ]);
        });

        if ($request->boolean('modo_rut') || $request->filled('rut_filtro')) {
            $request->merge([
                'rut_proveedor'   => (string) $request->input('rut_filtro', ''),
                'estado_finanzas' => (string) $request->input('estado_filtro', ''),
                'fecha_desde'     => (string) $request->input('fecha_desde', ''),
                'fecha_hasta'     => (string) $request->input('fecha_hasta', ''),
            ]);
            return $this->obtenerFacturasPorRut($request);
        }

        return $this->obtenerFacturasOficio($factura->id_pago);
    }

    /**
     * Etapa 5.2: Estado "DEVOLVER ANTECEDENTES".
     * Afecta exclusivamente a la factura seleccionada y guarda motivo, fecha, hora y usuario.
     */
    public function devolverAntecedentes(Request $request, $id_pago)
    {
        self::asegurarEstructuraFinanzas();

        $user = auth()->user();
        if (!in_array(PagoFactura::ESTADO_DEVUELTO, self::estadosPermitidosParaUsuario($user), true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Su perfil no cuenta con permisos para devolver antecedentes al departamento de origen.',
            ], 403);
        }

        $motivo = trim((string) $request->input('motivo_devolucion'));
        if ($motivo === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'El motivo de devolución es obligatorio.',
            ], 422);
        }

        $factura = PagoFactura::findOrFail($id_pago);
        $esCorreccionPago = ($factura->estado_finanzas === PagoFactura::ESTADO_PAGADO);

        if ($esCorreccionPago && !self::puedeCorregirPago($user)) {
            return response()->json([
                'ok'      => false,
                'message' => 'No cuenta con permisos para modificar la condición de una factura PAGADA.',
            ], 403);
        }

        $ahora = Carbon::now();
        $fechaDevolucion = $ahora;

        if (
            $request->filled('fecha_devolucion') &&
            ($user->can('EDITAR FECHA DEVOLUCION FACTURA') || $user->hasRole('ADMINISTRADOR') || $user->hasRole('JEFE FINANZAS'))
        ) {
            try {
                $fechaDevolucion = Carbon::parse($request->input('fecha_devolucion'))->setTimeFrom($ahora);
            } catch (\Throwable $e) {
                $fechaDevolucion = $ahora;
            }
        }

        $estadoAnterior = $factura->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;
        $facturaAnulada = filter_var($request->input('factura_anulada', false), FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($factura, $estadoAnterior, $motivo, $fechaDevolucion, $ahora, $user, $esCorreccionPago, $facturaAnulada) {
            if ($esCorreccionPago) {
                PagoFinanza::where('factura_pago_id', $factura->id_pago)->delete();
            }

            $factura->update([
                'estado_finanzas'        => PagoFactura::ESTADO_DEVUELTO,
                'motivo_devolucion'      => $motivo,
                'fecha_devolucion'       => $fechaDevolucion,
                'fecha_ultima_gestion'   => $ahora,
                'usuario_ultima_gestion' => $user->id,
                'factura_anulada'        => $facturaAnulada,
            ]);

            SeguimientoFactura::create([
                'factura_pago_id'  => $factura->id_pago,
                'orden_id'         => $factura->id_orden_compra,
                'estado_anterior'  => $estadoAnterior,
                'estado_nuevo'     => PagoFactura::ESTADO_DEVUELTO,
                'motivo'           => $motivo,
                'observaciones'    => ($esCorreccionPago
                    ? 'Corrección de condición: PAGADO → DEVUELTO ANTECEDENTES. Se anuló el registro de pago asociado.'
                    : 'Antecedentes devueltos al departamento de origen para subsanación.')
                    . ($facturaAnulada ? ' [Factura Anulada: SI]' : ' [Factura Anulada: NO]'),
                'fecha_movimiento' => $fechaDevolucion,
                'usuario_id'       => $user->id,
            ]);

            Bitacora::create([
                'user_id'     => $user->id,
                'modulo'      => 'Facturas a Pago',
                'accion'      => $esCorreccionPago ? 'CORRECCION PAGO FACTURA' : 'DEVOLVER ANTECEDENTES',
                'descripcion' => "Factura N° {$factura->numero_factura} (ID Pago {$factura->id_pago}, Oficio {$factura->numero_oficio}) "
                    . ($esCorreccionPago ? 'corregida de PAGADO a DEVUELTO ANTECEDENTES' : 'devuelta')
                    . ($facturaAnulada ? ' [FACTURA ANULADA]' : '')
                    . ". Motivo: {$motivo}",
                'ip'          => request()->ip(),
                'user_agent'  => request()->userAgent(),
            ]);
        });

        if ($request->boolean('modo_rut') || $request->filled('rut_filtro')) {
            $request->merge([
                'rut_proveedor'   => (string) $request->input('rut_filtro', ''),
                'estado_finanzas' => (string) $request->input('estado_filtro', ''),
                'fecha_desde'     => (string) $request->input('fecha_desde', ''),
                'fecha_hasta'     => (string) $request->input('fecha_hasta', ''),
            ]);
            return $this->obtenerFacturasPorRut($request);
        }

        return $this->obtenerFacturasOficio($factura->id_pago);
    }

    /**
     * Etapa 2: Devolución desde OFICINA TESORERÍA a OFICINA PROCESOS Y RIESGOS.
     * Guarda registro histórico inmutable en seguimiento_facturas y bitácora sin afectar otras facturas.
     */
    public function devolverOficinaRiesgos(Request $request, $id_pago)
    {
        self::asegurarEstructuraFinanzas();

        $user = auth()->user();
        if (!in_array(PagoFactura::ESTADO_DEVUELTO_RIESGOS, self::estadosPermitidosParaUsuario($user), true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Su perfil no cuenta con permisos para devolver facturas a la Oficina de Procesos y Riesgos.',
            ], 403);
        }

        $motivo = trim((string) $request->input('motivo_devolucion'));
        if ($motivo === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'El motivo de devolución es obligatorio.',
            ], 422);
        }

        $factura = PagoFactura::findOrFail($id_pago);
        $esCorreccionPago = ($factura->estado_finanzas === PagoFactura::ESTADO_PAGADO);

        if ($esCorreccionPago && !self::puedeCorregirPago($user)) {
            return response()->json([
                'ok'      => false,
                'message' => 'No cuenta con permisos para modificar la condición de una factura PAGADA.',
            ], 403);
        }

        $ahora = Carbon::now();
        $fechaDevolucion = $ahora;

        if (
            $request->filled('fecha_devolucion') &&
            ($user->can('EDITAR FECHA DEVOLUCION FACTURA') || $user->hasRole('ADMINISTRADOR') || $user->hasRole('JEFE FINANZAS'))
        ) {
            try {
                $fechaDevolucion = Carbon::parse($request->input('fecha_devolucion'))->setTimeFrom($ahora);
            } catch (\Throwable $e) {
                $fechaDevolucion = $ahora;
            }
        }

        $estadoAnterior = $factura->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;
        $facturaAnulada = filter_var($request->input('factura_anulada', false), FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($factura, $estadoAnterior, $motivo, $fechaDevolucion, $ahora, $user, $esCorreccionPago, $facturaAnulada) {
            if ($esCorreccionPago) {
                PagoFinanza::where('factura_pago_id', $factura->id_pago)->delete();
            }

            $factura->update([
                'estado_finanzas'        => PagoFactura::ESTADO_DEVUELTO_RIESGOS,
                'motivo_devolucion'      => $motivo,
                'fecha_devolucion'       => $fechaDevolucion,
                'fecha_ultima_gestion'   => $ahora,
                'usuario_ultima_gestion' => $user->id,
                'factura_anulada'        => $facturaAnulada,
            ]);

            SeguimientoFactura::create([
                'factura_pago_id'  => $factura->id_pago,
                'orden_id'         => $factura->id_orden_compra,
                'estado_anterior'  => $estadoAnterior,
                'estado_nuevo'     => PagoFactura::ESTADO_DEVUELTO_RIESGOS,
                'motivo'           => $motivo,
                'observaciones'    => ($esCorreccionPago
                    ? 'Corrección de condición: PAGADO → DEVUELTO OFICINA RIESGOS. Devolución desde Tesorería a Oficina de Procesos y Riesgos.'
                    : 'Factura devuelta por Tesorería a la Oficina de Procesos y Riesgos para revisión.')
                    . ($facturaAnulada ? ' [Factura Anulada: SI]' : ' [Factura Anulada: NO]'),
                'fecha_movimiento' => $fechaDevolucion,
                'usuario_id'       => $user->id,
            ]);

            Bitacora::create([
                'user_id'     => $user->id,
                'modulo'      => 'Facturas a Pago',
                'accion'      => 'DEVOLVER A OF. RIESGOS',
                'descripcion' => "Factura N° {$factura->numero_factura} (ID Pago {$factura->id_pago}, Oficio {$factura->numero_oficio}) devuelta por Tesorería a Oficina de Procesos y Riesgos. Motivo: {$motivo}",
                'ip'          => request()->ip(),
                'user_agent'  => request()->userAgent(),
            ]);
        });

        if ($request->boolean('modo_rut') || $request->filled('rut_filtro')) {
            $request->merge([
                'rut_proveedor'   => (string) $request->input('rut_filtro', ''),
                'estado_finanzas' => (string) $request->input('estado_filtro', ''),
                'fecha_desde'     => (string) $request->input('fecha_desde', ''),
                'fecha_hasta'     => (string) $request->input('fecha_hasta', ''),
            ]);
            return $this->obtenerFacturasPorRut($request);
        }

        return $this->obtenerFacturasOficio($factura->id_pago);
    }

    /**
     * Etapa 5.3: Estado "PAGADO" – Registro único de pago de factura (con o sin Factoring).
     */
    public function registrarPago(Request $request, $id_pago)
    {
        self::asegurarEstructuraFinanzas();

        $user = auth()->user();
        if (!in_array(PagoFactura::ESTADO_PAGADO, self::estadosPermitidosParaUsuario($user), true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Su perfil no cuenta con permisos para registrar pagos de facturas.',
            ], 403);
        }

        $factura = PagoFactura::findOrFail($id_pago);

        // Regla 9: Evitar pagos duplicados
        if (
            $factura->estado_finanzas === PagoFactura::ESTADO_PAGADO ||
            PagoFinanza::where('factura_pago_id', $factura->id_pago)->exists()
        ) {
            return response()->json([
                'ok'      => false,
                'message' => 'Esta factura ya registra un pago en el sistema. No se permiten pagos duplicados.',
            ], 422);
        }

        if ((float) $factura->monto_factura <= 0) {
            return response()->json([
                'ok'      => false,
                'message' => 'El monto de la factura no es válido para registrar el pago.',
            ], 422);
        }

        $datos = $this->validarDatosPago($request);
        if (is_string($datos)) {
            return response()->json([
                'ok'      => false,
                'message' => $datos,
            ], 422);
        }

        $ahora = Carbon::now();

        DB::transaction(function () use ($factura, $datos, $ahora, $user) {
            $this->aplicarPagoFactura($factura, $datos, $ahora, $user);
        });

        if ($request->boolean('modo_rut') || $request->filled('rut_filtro')) {
            $request->merge([
                'rut_proveedor'   => (string) $request->input('rut_filtro', ''),
                'estado_finanzas' => (string) $request->input('estado_filtro', ''),
                'fecha_desde'     => (string) $request->input('fecha_desde', ''),
                'fecha_hasta'     => (string) $request->input('fecha_hasta', ''),
            ]);
            return $this->obtenerFacturasPorRut($request);
        }

        return $this->obtenerFacturasOficio($factura->id_pago);
    }

    /**
     * Pago masivo: registra un pago independiente (pagos_finanzas) por cada factura seleccionada
     * del mismo oficio, replicando los mismos antecedentes financieros. Operación atómica.
     */
    public function registrarPagoMasivo(Request $request)
    {
        self::asegurarEstructuraFinanzas();

        $user = auth()->user();
        if (!in_array(PagoFactura::ESTADO_PAGADO, self::estadosPermitidosParaUsuario($user), true)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Su perfil no cuenta con permisos para registrar pagos de facturas.',
            ], 403);
        }

        $ids = collect((array) $request->input('ids_pago', []))
            ->map(function ($i) { return (int) $i; })
            ->filter(function ($i) { return $i > 0; })
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Debe seleccionar al menos una factura para registrar el pago masivo.',
            ], 422);
        }

        $esModoRut     = $request->boolean('modo_rut') || $request->filled('rut_filtro');
        $rutFiltroRaw  = trim((string) $request->input('rut_filtro', ''));
        $rutFiltroNorm = ($esModoRut && $rutFiltroRaw !== '') ? PagoFactura::normalizarRutConGuion($rutFiltroRaw) : '';
        $facturaRef    = null;

        if (!$esModoRut) {
            $facturaRef = PagoFactura::with('pac')->find((int) $request->input('id_oficio'));
            if (!$facturaRef) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'No se pudo identificar el oficio de las facturas seleccionadas.',
                ], 422);
            }
        } elseif ($rutFiltroNorm !== '' && !preg_match('/^[0-9]{7,9}-[0-9K]$/', $rutFiltroNorm)) {
            return response()->json([
                'ok'      => false,
                'message' => 'El RUT de proveedor filtrado no es válido.',
            ], 422);
        }

        $datos = $this->validarDatosPago($request);
        if (is_string($datos)) {
            return response()->json([
                'ok'      => false,
                'message' => $datos,
            ], 422);
        }

        $ahora = Carbon::now();

        try {
            $resultado = DB::transaction(function () use ($ids, $facturaRef, $esModoRut, $rutFiltroNorm, $datos, $ahora, $user) {
                // Bloqueo de filas: evita que dos usuarios paguen simultáneamente la misma factura
                $facturas = PagoFactura::with('pac')
                    ->whereIn('id_pago', $ids->all())
                    ->orderBy('id_pago')
                    ->lockForUpdate()
                    ->get();

                if ($facturas->count() !== $ids->count()) {
                    throw new \RuntimeException('Una o más facturas seleccionadas ya no existen en el sistema.');
                }

                $total = 0.0;
                foreach ($facturas as $f) {
                    $estado = $f->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;

                    if ($esModoRut) {
                        if ($rutFiltroNorm !== '' && PagoFactura::normalizarRutConGuion($f->rut_proveedor) !== $rutFiltroNorm) {
                            throw new \RuntimeException("La factura N° {$f->numero_factura} no corresponde al RUT de proveedor filtrado ({$rutFiltroNorm}).");
                        }
                    } elseif (!$this->perteneceAlMismoOficio($facturaRef, $f)) {
                        throw new \RuntimeException("La factura N° {$f->numero_factura} no pertenece al oficio que se está gestionando.");
                    }
                    if ($estado !== PagoFactura::ESTADO_REVISADO) {
                        $label = PagoFactura::ESTADOS_FINANZAS[$estado] ?? $estado;
                        throw new \RuntimeException("La factura N° {$f->numero_factura} se encuentra en estado \"{$label}\". Solo se pueden pagar masivamente facturas \"Revisado sin observaciones\".");
                    }
                    if (PagoFinanza::where('factura_pago_id', $f->id_pago)->exists()) {
                        throw new \RuntimeException("La factura N° {$f->numero_factura} ya registra un pago. No se permiten pagos duplicados.");
                    }
                    if ((float) $f->monto_factura <= 0) {
                        throw new \RuntimeException("El monto de la factura N° {$f->numero_factura} no es válido para registrar el pago.");
                    }

                    $this->aplicarPagoFactura($f, $datos, $ahora, $user, true);
                    $total += (float) $f->monto_factura;
                }

                return ['cantidad' => $facturas->count(), 'total' => $total];
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage() . ' No se registró ningún pago.',
            ], 422);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'ok'      => false,
                'message' => 'Ocurrió un error al procesar el pago masivo. La operación fue revertida y no se registró ningún pago.',
            ], 500);
        }

        if ($esModoRut) {
            $request->merge([
                'rut_proveedor'   => $rutFiltroNorm,
                'estado_finanzas' => (string) $request->input('estado_filtro', ''),
                'fecha_desde'     => (string) $request->input('fecha_desde', ''),
                'fecha_hasta'     => (string) $request->input('fecha_hasta', ''),
            ]);
            $data = $this->obtenerFacturasPorRut($request)->getData(true);
        } else {
            $data = $this->obtenerFacturasOficio($facturaRef->id_pago)->getData(true);
        }
        $data['masivo'] = [
            'cantidad'     => $resultado['cantidad'],
            'total_format' => '$ ' . number_format($resultado['total'], 0, ',', '.'),
        ];

        return response()->json($data);
    }

    /**
     * Valida los antecedentes del formulario de pago (individual o masivo).
     * Retorna un arreglo con los datos normalizados o un string con el mensaje de error.
     */
    private function validarDatosPago(Request $request)
    {
        $fechaPagoFactura = trim((string) $request->input('fecha_pago_factura'));
        $factoringInput   = strtoupper(trim((string) $request->input('factoring')));

        if ($fechaPagoFactura === '') {
            return 'La Fecha de pago de factura es obligatoria.';
        }
        if (!in_array($factoringInput, ['SI', 'NO'], true)) {
            return 'Debe seleccionar si el pago corresponde a Factoring (SI / NO).';
        }

        $datos = [
            'fecha_pago_factura' => $fechaPagoFactura,
            'es_factoring'       => ($factoringInput === 'SI'),
            'rut_factoring'      => null,
            'nombre_factoring'   => null,
            'fecha_factoring'    => null,
            'fecha_pago_banco'     => null,
            'observaciones'        => null,
            'numero_transferencia' => null,
            'numero_nomina'        => null,
        ];

        $datos['numero_transferencia'] = trim((string) $request->input('numero_transferencia'));
        $datos['numero_nomina']        = trim((string) $request->input('numero_nomina'));

        if ($datos['es_factoring']) {
            // Regla 10: Validar campos de factoring únicamente cuando factoring sea SI
            $datos['rut_factoring']    = PagoFactura::normalizarRutConGuion($request->input('rut_factoring'));
            $datos['nombre_factoring'] = strtoupper(trim((string) $request->input('nombre_factoring')));
            $datos['fecha_factoring']  = trim((string) $request->input('fecha_factoring'));

            if (!preg_match('/^[0-9]+-[0-9Kk]$/', $datos['rut_factoring'])) {
                return 'El RUT de Factoring es obligatorio y debe tener formato sin puntos y con guion (Ej: 76123456-K).';
            }
            if ($datos['nombre_factoring'] === '') {
                return 'El Nombre del Factoring es obligatorio.';
            }
            if ($datos['fecha_factoring'] === '') {
                return 'La Fecha de Factoring es obligatoria.';
            }
        } else {
            // Regla 11: Validar campos bancarios únicamente cuando factoring sea NO
            $datos['fecha_pago_banco'] = trim((string) $request->input('fecha_pago_banco'));
            $datos['observaciones']    = trim((string) $request->input('observaciones'));

            if ($datos['fecha_pago_banco'] === '') {
                return 'La Fecha de pago banco es obligatoria cuando no aplica Factoring.';
            }
        }

        if ($datos['numero_transferencia'] === '') {
            return 'El N° de Transferencia es obligatorio.';
        }
        if ($datos['numero_nomina'] === '') {
            return 'El N° de Nómina es obligatorio.';
        }

        return $datos;
    }

    /**
     * Registra el pago de UNA factura: pagos_finanzas + estado PAGADO + seguimiento + bitácora.
     * Debe invocarse dentro de DB::transaction.
     */
    private function aplicarPagoFactura(PagoFactura $factura, array $datos, Carbon $ahora, $user, bool $masivo = false): void
    {
        $estadoAnterior = $factura->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;
        $esFactoring    = $datos['es_factoring'];

        PagoFinanza::create([
            'factura_pago_id'    => $factura->id_pago,
            'orden_id'           => $factura->id_orden_compra,
            'fecha_pago_factura' => $datos['fecha_pago_factura'],
            'factoring'          => $esFactoring,
            'rut_factoring'      => $esFactoring ? $datos['rut_factoring'] : null,
            'nombre_factoring'   => $esFactoring ? $datos['nombre_factoring'] : null,
            'fecha_factoring'    => $esFactoring ? $datos['fecha_factoring'] : null,
            'fecha_pago_banco'     => !$esFactoring ? $datos['fecha_pago_banco'] : null,
            'observaciones'        => !$esFactoring ? $datos['observaciones'] : null,
            'numero_transferencia' => $datos['numero_transferencia'],
            'numero_nomina'        => $datos['numero_nomina'],
            'usuario_pago'         => $user->id,
        ]);

        $factura->update([
            'estado_finanzas'        => PagoFactura::ESTADO_PAGADO,
            'fecha_ultima_gestion'   => $ahora,
            'usuario_ultima_gestion' => $user->id,
        ]);

        $resumenObs = $esFactoring
            ? "Pago registrado con Factoring ({$datos['nombre_factoring']}, RUT {$datos['rut_factoring']}, Fecha Factoring: " . Carbon::parse($datos['fecha_factoring'])->format('d-m-Y') . ", N° Transferencia: {$datos['numero_transferencia']}, N° Nómina: {$datos['numero_nomina']})."
            : "Pago registrado vía Banco (Fecha Banco: " . Carbon::parse($datos['fecha_pago_banco'])->format('d-m-Y') . ", N° Transferencia: {$datos['numero_transferencia']}, N° Nómina: {$datos['numero_nomina']})" . ($datos['observaciones'] ? ". Obs: {$datos['observaciones']}" : ".");

        if ($masivo) {
            $resumenObs = '[Pago masivo] ' . $resumenObs;
        }

        SeguimientoFactura::create([
            'factura_pago_id'  => $factura->id_pago,
            'orden_id'         => $factura->id_orden_compra,
            'estado_anterior'  => $estadoAnterior,
            'estado_nuevo'     => PagoFactura::ESTADO_PAGADO,
            'motivo'           => null,
            'observaciones'    => $resumenObs,
            'fecha_movimiento' => $ahora,
            'usuario_id'       => $user->id,
        ]);

        Bitacora::create([
            'user_id'     => $user->id,
            'modulo'      => 'Facturas a Pago',
            'accion'      => $masivo ? 'REGISTRAR PAGO MASIVO' : 'REGISTRAR PAGO',
            'descripcion' => "Pago registrado para Factura N° {$factura->numero_factura} (ID Pago {$factura->id_pago}, Oficio {$factura->numero_oficio}) por $ " . number_format((float) $factura->monto_factura, 0, ',', '.'),
            'ip'          => request()->ip(),
            'user_agent'  => request()->userAgent(),
        ]);
    }

    /**
     * Verifica que una factura pertenezca al mismo oficio (N°, fecha, tipo de documento y departamento).
     */
    private function perteneceAlMismoOficio(PagoFactura $ref, PagoFactura $f): bool
    {
        if ((string) $ref->numero_oficio !== (string) $f->numero_oficio) return false;
        if ((int) $ref->tipo_documento_id !== (int) $f->tipo_documento_id) return false;
        if (Carbon::parse($ref->fecha_oficio)->toDateString() !== Carbon::parse($f->fecha_oficio)->toDateString()) return false;

        $deptoRef = $ref->pac?->departamento_id;
        if ($deptoRef !== null && (int) $deptoRef !== (int) ($f->pac?->departamento_id)) return false;

        return true;
    }

    /**
     * Garantiza que la tabla exportaciones_pdf exista en la base de datos.
     */
    public static function asegurarEstructuraExportacionesPdf(): void
    {
        if (!Schema::hasTable('exportaciones_pdf')) {
            Schema::create('exportaciones_pdf', function (Blueprint $table) {
                $table->id();
                $table->string('folio', 40)->unique();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('usuario_nombre', 150);
                $table->string('rut_filtro', 20)->nullable();
                $table->text('ruts_incluidos')->nullable();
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
        } elseif (!Schema::hasColumn('exportaciones_pdf', 'ruts_incluidos')) {
            Schema::table('exportaciones_pdf', function (Blueprint $table) {
                $table->text('ruts_incluidos')->nullable()->after('rut_filtro');
            });
        }
    }

    /**
     * Vista de historial y consulta de exportaciones PDF generadas.
     */
    public function exportacionesPdf(Request $request)
    {
        self::asegurarEstructuraExportacionesPdf();

        $query = ExportacionPdf::with('usuario');

        if ($request->filled('folio')) {
            $folio = strtoupper(trim((string) $request->input('folio')));
            $query->whereRaw("UPPER(COALESCE(folio, '')) LIKE ?", ["%{$folio}%"]);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('rut_filtro')) {
            $rutRaw = trim((string) $request->input('rut_filtro'));
            $rut = strtoupper(str_replace('.', '', $rutRaw));
            $rutSinGuion = strtoupper(preg_replace('/[^0-9kK]/', '', $rutRaw));
            $query->where(function ($q) use ($rut, $rutSinGuion) {
                $q->whereRaw("REPLACE(UPPER(COALESCE(rut_filtro, '')), '.', '') LIKE ?", ["%{$rut}%"])
                  ->orWhereRaw("REPLACE(UPPER(COALESCE(ruts_incluidos, '')), '.', '') LIKE ?", ["%{$rut}%"])
                  ->orWhere(function ($legacy) use ($rutSinGuion) {
                      $legacy->whereNull('rut_filtro')
                             ->whereNull('ruts_incluidos');
                      if ($rutSinGuion !== '') {
                          $legacy->whereExists(function ($sub) use ($rutSinGuion) {
                              $sub->select(DB::raw(1))
                                  ->from('pago_facturas')
                                  ->whereRaw("REGEXP_REPLACE(UPPER(COALESCE(pago_facturas.rut_proveedor, '')), '[^0-9K]', '', 'g') LIKE ?", ["%{$rutSinGuion}%"])
                                  ->where(function ($fc) {
                                      $fc->whereNull('pago_facturas.created_at')
                                         ->orWhereColumn('pago_facturas.created_at', '<=', 'exportaciones_pdf.created_at');
                                  })
                                  ->where(function ($estCond) {
                                      $estCond->whereNull('exportaciones_pdf.estado_filtro')
                                              ->orWhere('exportaciones_pdf.estado_filtro', '')
                                              ->orWhereColumn('pago_facturas.estado_finanzas', 'exportaciones_pdf.estado_filtro')
                                              ->orWhere(function ($pend) {
                                                  $pend->where('exportaciones_pdf.estado_filtro', PagoFactura::ESTADO_PENDIENTE)
                                                       ->whereNull('pago_facturas.estado_finanzas');
                                              });
                                  });
                          });
                      }
                  });
            });
        }

        if ($request->filled('estado_filtro')) {
            $query->where('estado_filtro', trim((string) $request->input('estado_filtro')));
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->input('fecha_desde'));
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->input('fecha_hasta'));
        }

        $exportaciones = $query->orderByDesc('id')->paginate(20)->withQueryString();

        $usuariosIds = ExportacionPdf::whereNotNull('user_id')->distinct()->pluck('user_id');
        $usuarios = User::whereIn('id', $usuariosIds)->orderBy('name')->get();
        $estadosFiltro = PagoFactura::ESTADOS_FINANZAS;

        return view('pago_factura.exportar_pdf', compact(
            'exportaciones',
            'usuarios',
            'estadosFiltro'
        ));
    }

    /**
     * Guarda una copia física del PDF generado en storage/app/exportaciones_pdf/ y registra auditoría + Bitácora.
     */
    public function guardarExportacionPdf(Request $request)
    {
        self::asegurarEstructuraExportacionesPdf();

        $pdfBase64 = (string) $request->input('pdf_base64', '');
        if ($pdfBase64 === '') {
            return response()->json(['ok' => false, 'message' => 'No se recibió el contenido PDF.'], 422);
        }

        if (str_contains($pdfBase64, ',')) {
            $pdfBase64 = substr($pdfBase64, strpos($pdfBase64, ',') + 1);
        }

        $binario = base64_decode($pdfBase64, true);
        if ($binario === false || !str_starts_with($binario, '%PDF-')) {
            return response()->json(['ok' => false, 'message' => 'El archivo recibido no corresponde a un PDF válido.'], 422);
        }

        $user = auth()->user();
        $folio = strtoupper(preg_replace('/[^A-Z0-9\-]/i', '', (string) $request->input('folio', '')));
        if ($folio === '' || ExportacionPdf::where('folio', $folio)->exists()) {
            $siguienteId = ((int) ExportacionPdf::max('id')) + 1;
            $folio = 'EXP-' . date('Ymd') . '-' . str_pad((string) $siguienteId, 5, '0', STR_PAD_LEFT);
            while (ExportacionPdf::where('folio', $folio)->exists()) {
                $siguienteId++;
                $folio = 'EXP-' . date('Ymd') . '-' . str_pad((string) $siguienteId, 5, '0', STR_PAD_LEFT);
            }
        }

        $dirRel = 'exportaciones_pdf';
        $dirAbs = storage_path('app/' . $dirRel);
        if (!is_dir($dirAbs)) {
            @mkdir($dirAbs, 0755, true);
        }

        $archivoRel = $dirRel . '/' . $folio . '.pdf';
        $archivoAbs = storage_path('app/' . $archivoRel);
        if (file_put_contents($archivoAbs, $binario) === false) {
            return response()->json(['ok' => false, 'message' => 'No se pudo guardar el archivo PDF en el servidor.'], 500);
        }

        $rutFiltro = trim((string) $request->input('rut_filtro', ''));
        $rutsIncluidos = strtoupper(str_replace('.', '', trim((string) $request->input('ruts_incluidos', ''))));
        $estadoFiltro = trim((string) $request->input('estado_filtro', ''));
        $totalFacturas = max(0, (int) $request->input('total_facturas', 0));
        $montoTotal = max(0, (float) $request->input('monto_total', 0));

        $registro = ExportacionPdf::create([
            'folio'          => $folio,
            'user_id'        => $user?->id,
            'usuario_nombre' => $user?->name ?? 'Sistema',
            'rut_filtro'     => $rutFiltro !== '' ? $rutFiltro : null,
            'ruts_incluidos' => $rutsIncluidos !== '' ? $rutsIncluidos : null,
            'estado_filtro'  => $estadoFiltro !== '' ? $estadoFiltro : null,
            'total_facturas' => $totalFacturas,
            'monto_total'    => $montoTotal,
            'archivo_pdf'    => $archivoRel,
            'ip'             => $request->ip(),
            'user_agent'     => $request->userAgent(),
        ]);

        Bitacora::create([
            'user_id'     => $user?->id,
            'modulo'      => 'Facturas a Pago',
            'accion'      => 'EXPORTAR PDF FACTURAS',
            'descripcion' => "Exportación PDF Folio {$folio} generada por {$registro->usuario_nombre} (" . ($rutFiltro !== '' ? "RUT: {$rutFiltro}" : 'RUT: Todos') . ", " . ($estadoFiltro !== '' ? "Estado: {$estadoFiltro}" : 'Estado: Todos') . ", {$totalFacturas} factura(s), $ " . number_format($montoTotal, 0, ',', '.') . ").",
            'ip'          => $request->ip(),
            'user_agent'  => $request->userAgent(),
        ]);

        return response()->json([
            'ok'    => true,
            'id'    => $registro->id,
            'folio' => $registro->folio,
        ]);
    }

    /**
     * Permite visualizar o descargar un PDF previamente respaldado por su ID.
     */
    public function descargarExportacionPdf(Request $request, $id)
    {
        self::asegurarEstructuraExportacionesPdf();

        $registro = ExportacionPdf::findOrFail($id);
        $archivoAbs = storage_path('app/' . $registro->archivo_pdf);

        if (!is_file($archivoAbs)) {
            return redirect()
                ->route('pago_factura.exportar_pdf')
                ->with('mensaje', 'El archivo PDF del folio ' . $registro->folio . ' no se encuentra en el servidor.')
                ->with('icono', 'error');
        }

        $nombreDescarga = $registro->folio . '.pdf';
        if ($request->boolean('download')) {
            return response()->download($archivoAbs, $nombreDescarga, [
                'Content-Type' => 'application/pdf',
            ]);
        }

        return response()->file($archivoAbs, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombreDescarga . '"',
        ]);
    }
}
