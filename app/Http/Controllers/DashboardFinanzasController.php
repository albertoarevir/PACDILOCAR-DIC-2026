<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use App\Models\PagoFactura;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardFinanzasController extends Controller
{
    /**
     * Rangos configurables de antigüedad (en días) para facturas pendientes de pago.
     */
    private const RANGOS_ANTIGUEDAD = [
        ['clave' => '0_5',   'etiqueta' => '0 a 5 días',     'min' => 0,  'max' => 5],
        ['clave' => '6_10',  'etiqueta' => '6 a 10 días',    'min' => 6,  'max' => 10],
        ['clave' => '11_25', 'etiqueta' => '11 a 25 días',   'min' => 11, 'max' => 25],
        ['clave' => 'mas_25','etiqueta' => 'Más de 25 días', 'min' => 26, 'max' => null],
    ];

    /**
     * Verifica que el usuario autenticado tenga acceso al módulo Facturas a Pago / Dashboard Finanzas.
     */
    private function autorizarAcceso(): void
    {
        $user = auth()->user();
        $autorizado = $user && (
            $user->hasAnyRole([
                'ADMINISTRADOR',
                'JEFE FINANZAS',
                'REVISOR',
                'OFICINA DE PARTES',
                'OFICINA PROCESOS Y RIESGOS',
                'OFICINA PAGO DE FACTURA',
            ]) ||
            $user->can('MENU FACTURAS A PAGO') ||
            $user->can('GESTIONAR FACTURAS FINANZAS') ||
            $user->can('REGISTRAR PAGO FACTURA')
        );

        if (!$autorizado) {
            abort(403, 'No cuenta con autorización para acceder al Dashboard de Finanzas.');
        }
    }

    /**
     * Vista principal del Dashboard Ejecutivo de Finanzas L.8.
     */
    public function index(Request $request)
    {
        $this->autorizarAcceso();
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        try {
            \Illuminate\Support\Facades\Artisan::call('view:clear');
        } catch (\Throwable $e) {
            // Ignorar si no tiene permisos de escritura temporal
        }
        PagoFacturaController::asegurarEstructuraFinanzas();

        $departamentos  = Departamento::orderBy('detalle')->get();
        $tiposDocumento = PagoFactura::TIPOS_DOCUMENTO;
        $estadosFiltro  = PagoFactura::ESTADOS_FINANZAS;

        $modalidades = DB::table('pago_facturas as pf')
            ->leftJoin('modalidads as m', 'pf.id_licitacion', '=', 'm.id')
            ->selectRaw("DISTINCT NULLIF(TRIM(m.modalidad), '') as modalidad")
            ->whereRaw("NULLIF(TRIM(m.modalidad), '') IS NOT NULL")
            ->orderBy('modalidad')
            ->pluck('modalidad');

        $aniosOficio = DB::table('pago_facturas')
            ->whereNotNull('fecha_oficio')
            ->selectRaw('DISTINCT CAST(EXTRACT(YEAR FROM fecha_oficio) AS INTEGER) as anio')
            ->pluck('anio');
        $aniosPago = DB::table('pagos_finanzas')
            ->whereNotNull('fecha_pago_factura')
            ->selectRaw('DISTINCT CAST(EXTRACT(YEAR FROM fecha_pago_factura) AS INTEGER) as anio')
            ->pluck('anio');
        $aniosDisponibles = $aniosOficio->merge($aniosPago)->unique()->sortDesc()->values();

        if ($aniosDisponibles->isEmpty()) {
            $aniosDisponibles = collect([(int) date('Y')]);
        }

        $anioDefault = (int) ($aniosDisponibles->first() ?: date('Y'));
        $datosIniciales = $this->compilarDatosDashboard($request, $anioDefault);

        return view('pago_factura.dashboard_finanzas', compact(
            'departamentos',
            'tiposDocumento',
            'estadosFiltro',
            'modalidades',
            'aniosDisponibles',
            'anioDefault',
            'datosIniciales'
        ));
    }

    /**
     * Endpoint JSON para actualizar dinámicamente los indicadores y gráficos vía AJAX.
     */
    public function datos(Request $request)
    {
        $this->autorizarAcceso();
        PagoFacturaController::asegurarEstructuraFinanzas();

        $validated = $request->validate([
            'fecha_desde'       => ['nullable', 'date'],
            'fecha_hasta'       => ['nullable', 'date'],
            'departamento_id'   => ['nullable', 'integer'],
            'estado_finanzas'   => ['nullable', 'in:' . implode(',', array_keys(PagoFactura::ESTADOS_FINANZAS))],
            'tipo_documento_id' => ['nullable', 'integer'],
            'modalidad'         => ['nullable', 'string', 'max:120'],
            'factoring'         => ['nullable', 'in:SI,NO'],
            'rut_proveedor'     => ['nullable', 'string', 'max:30'],
            'anio_evolucion'    => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $req = new Request($validated);
        $anioDefault = (int) ($validated['anio_evolucion'] ?? date('Y'));

        return response()->json([
            'ok'    => true,
            'datos' => $this->compilarDatosDashboard($req, $anioDefault),
        ]);
    }

    /**
     * Construye la consulta base 1:1 por factura (sin joins 1:N que dupliquen montos).
     */
    private function queryBaseFacturas(Request $request, bool $aplicarFiltroFechasRecepcion = true)
    {
        $query = DB::table('pago_facturas as pf')
            ->leftJoin('pacs as p', 'pf.id_proyecto', '=', 'p.id')
            ->leftJoin('departamentos as d', 'p.departamento_id', '=', 'd.id')
            ->leftJoin('modalidads as m', 'pf.id_licitacion', '=', 'm.id')
            ->leftJoin('ordens as o', 'pf.id_orden_compra', '=', 'o.id')
            ->leftJoin('pagos_finanzas as pfin', 'pf.id_pago', '=', 'pfin.factura_pago_id');

        if ($request->filled('departamento_id')) {
            $query->where('p.departamento_id', (int) $request->input('departamento_id'));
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

        if ($request->filled('tipo_documento_id')) {
            $query->where('pf.tipo_documento_id', (int) $request->input('tipo_documento_id'));
        }

        if ($request->filled('modalidad')) {
            $mod = trim((string) $request->input('modalidad'));
            $query->whereRaw("NULLIF(TRIM(m.modalidad), '') = ?", [$mod]);
        }

        if ($request->filled('factoring')) {
            $fact = strtoupper((string) $request->input('factoring'));
            if ($fact === 'SI') {
                $query->where('pfin.factoring', true);
            } elseif ($fact === 'NO') {
                $query->where('pfin.factoring', false);
            }
        }

        if ($request->filled('rut_proveedor')) {
            $rut = strtoupper(trim((string) $request->input('rut_proveedor')));
            $query->whereRaw("UPPER(COALESCE(pf.rut_proveedor, '')) LIKE ?", ["%{$rut}%"]);
        }

        if ($aplicarFiltroFechasRecepcion) {
            if ($request->filled('fecha_desde')) {
                $query->whereDate('pf.fecha_oficio', '>=', $request->input('fecha_desde'));
            }
            if ($request->filled('fecha_hasta')) {
                $query->whereDate('pf.fecha_oficio', '<=', $request->input('fecha_hasta'));
            }
        }

        return $query;
    }

    /**
     * Compila todos los bloques del Dashboard Ejecutivo desde PostgreSQL.
     */
    private function compilarDatosDashboard(Request $request, int $anioDefault): array
    {
        $anioEvolucion = (int) ($request->input('anio_evolucion') ?: $anioDefault);

        // ── 1. KPIs DE RECEPCIÓN Y ESTADO ACTUAL (filtrados por fecha_oficio) ──
        $kpisRecepcion = $this->queryBaseFacturas($request, true)
            ->selectRaw("
                COUNT(pf.id_pago) as total_recibidas,
                COALESCE(SUM(pf.monto_factura), 0) as monto_total_facturado,
                SUM(CASE WHEN COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') = 'PENDIENTE DE REVISION' THEN 1 ELSE 0 END) as cant_pendientes,
                SUM(CASE WHEN pf.estado_finanzas = 'REVISADO SIN OBSERVACIONES' THEN 1 ELSE 0 END) as cant_revisadas,
                SUM(CASE WHEN pf.estado_finanzas = 'REVISADO CON OBSERVACIONES' THEN 1 ELSE 0 END) as cant_revisadas_obs,
                SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO ANTECEDENTES' THEN 1 ELSE 0 END) as cant_devueltas,
                SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO OFICINA RIESGOS' THEN 1 ELSE 0 END) as cant_devueltas_riesgos,
                SUM(CASE WHEN pf.estado_finanzas = 'PAGO RECHAZADO' THEN 1 ELSE 0 END) as cant_pago_rechazado,
                SUM(CASE WHEN pf.estado_finanzas = 'PAGADO' THEN 1 ELSE 0 END) as cant_pagadas_estado,
                COALESCE(SUM(CASE WHEN COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') != 'PAGADO' THEN pf.monto_factura ELSE 0 END), 0) as monto_pendiente,
                COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'PAGADO' THEN pf.monto_factura ELSE 0 END), 0) as monto_pagado_estado
            ")
            ->first();

        // ── Indicadores de pago efectivo (filtrados por pfin.fecha_pago_factura cuando hay fechas) ──
        $queryPagosEfectivos = $this->queryBaseFacturas($request, false)
            ->whereNotNull('pfin.id')
            ->where('pf.estado_finanzas', PagoFactura::ESTADO_PAGADO);
        if ($request->filled('fecha_desde')) {
            $queryPagosEfectivos->whereDate('pfin.fecha_pago_factura', '>=', $request->input('fecha_desde'));
        }
        if ($request->filled('fecha_hasta')) {
            $queryPagosEfectivos->whereDate('pfin.fecha_pago_factura', '<=', $request->input('fecha_hasta'));
        }
        $kpisPago = $queryPagosEfectivos
            ->selectRaw("
                COUNT(pf.id_pago) as cant_pagadas_periodo,
                COALESCE(SUM(pf.monto_factura), 0) as monto_total_pagado,
                SUM(CASE WHEN pfin.factoring = true THEN 1 ELSE 0 END) as cant_factoring_si,
                COALESCE(SUM(CASE WHEN pfin.factoring = true THEN pf.monto_factura ELSE 0 END), 0) as monto_factoring_si,
                SUM(CASE WHEN pfin.factoring = false THEN 1 ELSE 0 END) as cant_factoring_no,
                COALESCE(SUM(CASE WHEN pfin.factoring = false THEN pf.monto_factura ELSE 0 END), 0) as monto_factoring_no
            ")
            ->first();

        $totalRecibidas       = (int) ($kpisRecepcion->total_recibidas ?? 0);
        $montoFacturado       = (float) ($kpisRecepcion->monto_total_facturado ?? 0);
        $cantPendientes       = (int) ($kpisRecepcion->cant_pendientes ?? 0);
        $cantRevisadas        = (int) ($kpisRecepcion->cant_revisadas ?? 0);
        $cantRevisadasObs     = (int) ($kpisRecepcion->cant_revisadas_obs ?? 0);
        $cantDevueltas        = (int) ($kpisRecepcion->cant_devueltas ?? 0);
        $cantDevueltasRiesgos = (int) ($kpisRecepcion->cant_devueltas_riesgos ?? 0);
        $cantPagoRechazado    = (int) ($kpisRecepcion->cant_pago_rechazado ?? 0);
        $cantPagadasEst       = (int) ($kpisRecepcion->cant_pagadas_estado ?? 0);
        $montoPendiente       = (float) ($kpisRecepcion->monto_pendiente ?? 0);
        $cantPagadasPer       = (int) ($kpisPago->cant_pagadas_periodo ?? 0);
        $montoPagadoPer       = (float) ($kpisPago->monto_total_pagado ?? 0);

        $variacionRecibidas = $this->calcularVariacionPeriodoAnterior($request, $totalRecibidas);

        $pct = function (int $parte, int $total): float {
            return $total > 0 ? round(($parte / $total) * 100, 1) : 0.0;
        };

        // ── 2. DISTRIBUCIÓN POR ESTADO ACTUAL ──
        $distribucionEstados = [
            ['estado' => 'Pendiente de revisión',      'cantidad' => $cantPendientes,       'porcentaje' => $pct($cantPendientes, $totalRecibidas),       'color' => '#ffc107'],
            ['estado' => 'Revisado sin observaciones', 'cantidad' => $cantRevisadas,        'porcentaje' => $pct($cantRevisadas, $totalRecibidas),        'color' => '#007bff'],
            ['estado' => 'Revisado con observaciones', 'cantidad' => $cantRevisadasObs,     'porcentaje' => $pct($cantRevisadasObs, $totalRecibidas),     'color' => '#17a2b8'],
            ['estado' => 'Devolver antecedentes Depto.', 'cantidad' => $cantDevueltas,      'porcentaje' => $pct($cantDevueltas, $totalRecibidas),        'color' => '#dc3545'],
            ['estado' => 'Devolver Of. de Riesgos',    'cantidad' => $cantDevueltasRiesgos, 'porcentaje' => $pct($cantDevueltasRiesgos, $totalRecibidas), 'color' => '#fd7e14'],
            ['estado' => 'Pago Rechazado',             'cantidad' => $cantPagoRechazado,    'porcentaje' => $pct($cantPagoRechazado, $totalRecibidas),    'color' => '#343a40'],
            ['estado' => 'Pagada',                     'cantidad' => $cantPagadasEst,       'porcentaje' => $pct($cantPagadasEst, $totalRecibidas),       'color' => '#28a745'],
        ];

        // ── 3 & 8. COMPARACIÓN Y RANKING POR DEPARTAMENTO (solo departamentos con registros) ──
        $filasDeptos = $this->queryBaseFacturas($request, true)
            ->selectRaw("
                COALESCE(d.detalle, 'Sin Departamento') as departamento,
                COUNT(DISTINCT CONCAT(pf.numero_oficio, '|', CAST(pf.fecha_oficio AS TEXT), '|', CAST(pf.tipo_documento_id AS TEXT))) as cant_oficios,
                COUNT(pf.id_pago) as cant_facturas,
                COALESCE(SUM(pf.monto_factura), 0) as monto_facturado,
                SUM(CASE WHEN pf.estado_finanzas = 'PAGADO' THEN 1 ELSE 0 END) as facturas_pagadas,
                COALESCE(SUM(CASE WHEN pf.estado_finanzas = 'PAGADO' THEN pf.monto_factura ELSE 0 END), 0) as monto_pagado,
                SUM(CASE WHEN COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') != 'PAGADO' THEN 1 ELSE 0 END) as facturas_pendientes,
                COALESCE(SUM(CASE WHEN COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') != 'PAGADO' THEN pf.monto_factura ELSE 0 END), 0) as monto_pendiente,
                SUM(CASE WHEN pf.estado_finanzas = 'DEVUELTO ANTECEDENTES' THEN 1 ELSE 0 END) as facturas_devueltas
            ")
            ->groupBy('d.detalle')
            ->havingRaw('COUNT(pf.id_pago) > 0')
            ->orderByRaw("COALESCE(d.detalle, 'Sin Departamento') ASC")
            ->get()
            ->map(function ($row) {
                $tot = (int) $row->cant_facturas;
                $pag = (int) $row->facturas_pagadas;
                return [
                    'departamento'        => $row->departamento,
                    'cant_oficios'        => (int) $row->cant_oficios,
                    'cant_facturas'       => $tot,
                    'monto_facturado'     => (float) $row->monto_facturado,
                    'facturas_pagadas'    => $pag,
                    'monto_pagado'        => (float) $row->monto_pagado,
                    'facturas_pendientes' => (int) $row->facturas_pendientes,
                    'monto_pendiente'     => (float) $row->monto_pendiente,
                    'facturas_devueltas'  => (int) $row->facturas_devueltas,
                    'porcentaje_pago'     => $tot > 0 ? round(($pag / $tot) * 100, 1) : 0.0,
                ];
            })
            ->values();

        // ── 4. EVOLUCIÓN MENSUAL (Recepción por fecha_oficio vs Pago por fecha_pago_factura) ──
        $evolucionMensual = $this->obtenerEvolucionMensual($request, $anioEvolucion);

        // ── 5. ANÁLISIS DE FACTORING ──
        $cantFactSi   = (int) ($kpisPago->cant_factoring_si ?? 0);
        $montoFactSi  = (float) ($kpisPago->monto_factoring_si ?? 0);
        $cantFactNo   = (int) ($kpisPago->cant_factoring_no ?? 0);
        $montoFactNo  = (float) ($kpisPago->monto_factoring_no ?? 0);
        $totalPagModal = $cantFactSi + $cantFactNo;

        $factoring = [
            'con_factoring_cant'  => $cantFactSi,
            'con_factoring_monto' => $montoFactSi,
            'con_factoring_pct'   => $pct($cantFactSi, $totalPagModal),
            'sin_factoring_cant'  => $cantFactNo,
            'sin_factoring_monto' => $montoFactNo,
            'sin_factoring_pct'   => $pct($cantFactNo, $totalPagModal),
        ];

        // ── 6. ANTIGÜEDAD DE FACTURAS PENDIENTES DE PAGO (excluye PAGADO) ──
        $antiguedad = $this->obtenerAntiguedadPendientes($request);

        // ── 7. INDICADORES DE GESTIÓN Y SEGUIMIENTO ──
        $gestion = $this->obtenerIndicadoresGestion($request, $totalRecibidas, $cantPagadasEst, $cantDevueltas, $montoPendiente);

        // ── 8. TIEMPOS DE TRAMITACIÓN Y PAGO DE FACTURAS (created_at -> fecha_pago_factura) ──
        $tiemposTramitacion = $this->obtenerTiemposTramitacion($request, $anioEvolucion);

        return [
            'anio_evolucion' => $anioEvolucion,
            'kpis' => [
                'total_recibidas'       => $totalRecibidas,
                'variacion_recibidas'   => $variacionRecibidas,
                'monto_total_facturado' => $montoFacturado,
                'facturas_pagadas'      => $cantPagadasPer,
                'facturas_pagadas_est'  => $cantPagadasEst,
                'pct_pagadas'           => $pct($cantPagadasEst, $totalRecibidas),
                'monto_total_pagado'    => $montoPagadoPer,
                'facturas_pendientes'   => $cantPendientes,
                'pct_pendientes'        => $pct($cantPendientes, $totalRecibidas),
                'monto_pendiente'       => $montoPendiente,
                'facturas_devueltas'    => $cantDevueltas,
                'pct_devueltas'         => $pct($cantDevueltas, $totalRecibidas),
                'facturas_revisadas'    => $cantRevisadas,
                'pct_revisadas'         => $pct($cantRevisadas, $totalRecibidas),
            ],
            'distribucion_estados' => $distribucionEstados,
            'departamentos'        => $filasDeptos,
            'evolucion_mensual'    => $evolucionMensual,
            'factoring'            => $factoring,
            'antiguedad'           => $antiguedad,
            'gestion'              => $gestion,
            'tiempos_tramitacion'  => $tiemposTramitacion,
        ];
    }

    /**
     * Calcula la variación porcentual respecto al período anterior equivalente.
     */
    private function calcularVariacionPeriodoAnterior(Request $request, int $actual): ?array
    {
        if ($request->filled('fecha_desde') && $request->filled('fecha_hasta')) {
            $desde = Carbon::parse($request->input('fecha_desde'))->startOfDay();
            $hasta = Carbon::parse($request->input('fecha_hasta'))->startOfDay();
            if ($hasta->lt($desde)) {
                return null;
            }
            $dias = $desde->diffInDays($hasta) + 1;
            $prevHasta = $desde->copy()->subDay();
            $prevDesde = $prevHasta->copy()->subDays($dias - 1);
            $etiqueta  = 'vs período anterior (' . $prevDesde->format('d-m-Y') . ' al ' . $prevHasta->format('d-m-Y') . ')';
        } else {
            // Sin rango explícito: compara el mes actual con el mes calendario anterior
            $hoy = Carbon::now();
            $desde = $hoy->copy()->startOfMonth();
            $hasta = $hoy->copy()->endOfMonth();
            $prevDesde = $hoy->copy()->subMonthNoOverflow()->startOfMonth();
            $prevHasta = $hoy->copy()->subMonthNoOverflow()->endOfMonth();

            $actual = (int) $this->queryBaseFacturas($request, false)
                ->whereDate('pf.fecha_oficio', '>=', $desde->toDateString())
                ->whereDate('pf.fecha_oficio', '<=', $hasta->toDateString())
                ->count('pf.id_pago');
            $etiqueta = 'mes actual vs mes anterior';
        }

        $anterior = (int) $this->queryBaseFacturas($request, false)
            ->whereDate('pf.fecha_oficio', '>=', $prevDesde->toDateString())
            ->whereDate('pf.fecha_oficio', '<=', $prevHasta->toDateString())
            ->count('pf.id_pago');

        if ($anterior === 0) {
            return [
                'porcentaje' => $actual > 0 ? 100.0 : 0.0,
                'tendencia'  => $actual > 0 ? 'up' : 'flat',
                'etiqueta'   => $etiqueta,
            ];
        }

        $diff = round((($actual - $anterior) / $anterior) * 100, 1);

        return [
            'porcentaje' => $diff,
            'tendencia'  => $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'flat'),
            'etiqueta'   => $etiqueta,
        ];
    }

    /**
     * Evolución mensual (Ene-Dic): recibidas por fecha_oficio vs pagadas por fecha_pago_factura.
     */
    private function obtenerEvolucionMensual(Request $request, int $anio): array
    {
        $recibidas = $this->queryBaseFacturas($request, false)
            ->whereYear('pf.fecha_oficio', $anio)
            ->selectRaw("
                CAST(EXTRACT(MONTH FROM pf.fecha_oficio) AS INTEGER) as mes,
                COUNT(pf.id_pago) as cantidad,
                COALESCE(SUM(pf.monto_factura), 0) as monto
            ")
            ->groupByRaw('CAST(EXTRACT(MONTH FROM pf.fecha_oficio) AS INTEGER)')
            ->get()
            ->keyBy('mes');

        $pagadas = $this->queryBaseFacturas($request, false)
            ->whereNotNull('pfin.id')
            ->where('pf.estado_finanzas', PagoFactura::ESTADO_PAGADO)
            ->whereYear('pfin.fecha_pago_factura', $anio)
            ->selectRaw("
                CAST(EXTRACT(MONTH FROM pfin.fecha_pago_factura) AS INTEGER) as mes,
                COUNT(pf.id_pago) as cantidad,
                COALESCE(SUM(pf.monto_factura), 0) as monto
            ")
            ->groupByRaw('CAST(EXTRACT(MONTH FROM pfin.fecha_pago_factura) AS INTEGER)')
            ->get()
            ->keyBy('mes');

        $mesesNombre = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
        ];

        $resultado = [];
        foreach ($mesesNombre as $m => $nombre) {
            $r = $recibidas->get($m);
            $p = $pagadas->get($m);
            $resultado[] = [
                'mes'               => $m,
                'etiqueta'          => $nombre,
                'cant_recibidas'    => $r ? (int) $r->cantidad : 0,
                'monto_recibido'    => $r ? (float) $r->monto : 0.0,
                'cant_pagadas'      => $p ? (int) $p->cantidad : 0,
                'monto_pagado'      => $p ? (float) $p->monto : 0.0,
            ];
        }

        return $resultado;
    }

    /**
     * Antigüedad de facturas no pagadas según fecha_oficio, identificando devueltas por separado.
     */
    private function obtenerAntiguedadPendientes(Request $request): array
    {
        $pendientes = $this->queryBaseFacturas($request, true)
            ->whereRaw("COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') != 'PAGADO'")
            ->whereNotNull('pf.fecha_oficio')
            ->select([
                'pf.id_pago',
                'pf.fecha_oficio',
                'pf.monto_factura',
                DB::raw("COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') as estado_finanzas"),
            ])
            ->get();

        $hoy = Carbon::today();
        $rangos = [];
        foreach (self::RANGOS_ANTIGUEDAD as $r) {
            $rangos[$r['clave']] = [
                'etiqueta'         => $r['etiqueta'],
                'cant_pendientes'  => 0,
                'monto_pendientes' => 0.0,
                'cant_revisadas'   => 0,
                'monto_revisadas'  => 0.0,
                'cant_devueltas'   => 0,
                'monto_devueltas'  => 0.0,
                'cant_total'       => 0,
                'monto_total'      => 0.0,
            ];
        }

        foreach ($pendientes as $item) {
            $fechaOficio = Carbon::parse($item->fecha_oficio)->startOfDay();
            $dias = max(0, (int) $fechaOficio->diffInDays($hoy, false));
            $monto = (float) $item->monto_factura;
            $est = $item->estado_finanzas;

            foreach (self::RANGOS_ANTIGUEDAD as $r) {
                $cumpleMin = ($dias >= $r['min']);
                $cumpleMax = ($r['max'] === null || $dias <= $r['max']);
                if ($cumpleMin && $cumpleMax) {
                    $rangos[$r['clave']]['cant_total']++;
                    $rangos[$r['clave']]['monto_total'] += $monto;
                    if ($est === PagoFactura::ESTADO_DEVUELTO) {
                        $rangos[$r['clave']]['cant_devueltas']++;
                        $rangos[$r['clave']]['monto_devueltas'] += $monto;
                    } elseif ($est === PagoFactura::ESTADO_REVISADO) {
                        $rangos[$r['clave']]['cant_revisadas']++;
                        $rangos[$r['clave']]['monto_revisadas'] += $monto;
                    } else {
                        $rangos[$r['clave']]['cant_pendientes']++;
                        $rangos[$r['clave']]['monto_pendientes'] += $monto;
                    }
                    break;
                }
            }
        }

        return array_values($rangos);
    }

    /**
     * Indicadores de gestión: porcentajes, tiempos promedio (con exclusiones informadas)
     * y eventos históricos de devolución sin duplicar filas de facturas.
     */
    private function obtenerIndicadoresGestion(
        Request $request,
        int $totalRecibidas,
        int $cantPagadasEst,
        int $cantDevueltasActual,
        float $montoPendiente
    ): array {
        // Tiempo promedio de pago (días entre fecha_oficio y fecha_pago_factura)
        $statsPago = $this->queryBaseFacturas($request, true)
            ->where('pf.estado_finanzas', PagoFactura::ESTADO_PAGADO)
            ->selectRaw("
                AVG(CASE WHEN pf.fecha_oficio IS NOT NULL AND pfin.fecha_pago_factura IS NOT NULL
                    THEN (pfin.fecha_pago_factura::date - pf.fecha_oficio::date) END) as promedio_dias,
                SUM(CASE WHEN pf.fecha_oficio IS NOT NULL AND pfin.fecha_pago_factura IS NOT NULL THEN 1 ELSE 0 END) as incluidos,
                SUM(CASE WHEN pf.fecha_oficio IS NULL OR pfin.fecha_pago_factura IS NULL THEN 1 ELSE 0 END) as excluidos
            ")
            ->first();

        // Subconsulta agregada 1:1 para primera revisión y conteo histórico de devoluciones
        $subSeg = DB::table('seguimiento_facturas')
            ->selectRaw("
                factura_pago_id,
                MIN(CASE WHEN estado_nuevo = 'REVISADO SIN OBSERVACIONES' THEN fecha_movimiento END) as primera_revision,
                SUM(CASE WHEN estado_nuevo = 'DEVUELTO ANTECEDENTES' THEN 1 ELSE 0 END) as eventos_devolucion
            ")
            ->groupBy('factura_pago_id');

        $statsSeg = $this->queryBaseFacturas($request, true)
            ->leftJoinSub($subSeg, 'seg', 'pf.id_pago', '=', 'seg.factura_pago_id')
            ->selectRaw("
                AVG(CASE WHEN pf.fecha_oficio IS NOT NULL AND seg.primera_revision IS NOT NULL
                    THEN (seg.primera_revision::date - pf.fecha_oficio::date) END) as promedio_dias_revision,
                SUM(CASE WHEN pf.fecha_oficio IS NOT NULL AND seg.primera_revision IS NOT NULL THEN 1 ELSE 0 END) as rev_incluidos,
                SUM(CASE WHEN pf.fecha_oficio IS NULL OR seg.primera_revision IS NULL THEN 1 ELSE 0 END) as rev_excluidos,
                COALESCE(SUM(seg.eventos_devolucion), 0) as total_eventos_devolucion
            ")
            ->first();

        return [
            'porcentaje_pagadas'          => $totalRecibidas > 0 ? round(($cantPagadasEst / $totalRecibidas) * 100, 1) : 0.0,
            'porcentaje_devolucion'       => $totalRecibidas > 0 ? round(($cantDevueltasActual / $totalRecibidas) * 100, 1) : 0.0,
            'monto_pendiente'             => $montoPendiente,
            'tiempo_promedio_pago'        => $statsPago && $statsPago->promedio_dias !== null ? round((float) $statsPago->promedio_dias, 1) : null,
            'pago_incluidos'              => (int) ($statsPago->incluidos ?? 0),
            'pago_excluidos'              => (int) ($statsPago->excluidos ?? 0),
            'tiempo_promedio_revision'    => $statsSeg && $statsSeg->promedio_dias_revision !== null ? round((float) $statsSeg->promedio_dias_revision, 1) : null,
            'revision_incluidos'          => (int) ($statsSeg->rev_incluidos ?? 0),
            'revision_excluidos'          => (int) ($statsSeg->rev_excluidos ?? 0),
            'facturas_devueltas_actuales' => $cantDevueltasActual,
            'eventos_historicos_devol'    => (int) ($statsSeg->total_eventos_devolucion ?? 0),
        ];
    }

    /**
     * Tiempos de tramitación y pago de facturas:
     * Fecha inicial: pf.created_at (recepción en Finanzas al pasar a "Enviada a Pago").
     * Fecha final:   pfin.fecha_pago_factura (pago efectivo en Finanzas).
     */
    private function obtenerTiemposTramitacion(Request $request, int $anioEvolucion): array
    {
        $filas = $this->queryBaseFacturas($request, true)
            ->select([
                'pf.id_pago',
                'pf.numero_oficio',
                'pf.numero_factura',
                'pf.rut_proveedor',
                'pf.razon_social',
                'pf.monto_factura',
                'pf.fecha_factura',
                'pf.factura_anulada',
                'pf.created_at as fecha_recepcion',
                DB::raw("COALESCE(pf.estado_finanzas, 'PENDIENTE DE REVISION') as estado_finanzas"),
                DB::raw("COALESCE(d.detalle, 'Sin Departamento') as departamento"),
                DB::raw("COALESCE(o.numero, CAST(pf.id_orden_compra AS TEXT)) as numero_orden"),
                'pfin.fecha_pago_factura',
            ])
            ->get();

        $hoy = Carbon::today();
        $rangosDef = [
            ['clave' => '0_5',    'etiqueta' => '0 a 5 días',     'min' => 0,  'max' => 5,    'color' => '#28a745'],
            ['clave' => '6_10',   'etiqueta' => '6 a 10 días',    'min' => 6,  'max' => 10,   'color' => '#007bff'],
            ['clave' => '11_20',  'etiqueta' => '11 a 20 días',   'min' => 11, 'max' => 20,   'color' => '#ffc107'],
            ['clave' => '21_30',  'etiqueta' => '21 a 30 días',   'min' => 21, 'max' => 30,   'color' => '#fd7e14'],
            ['clave' => 'mas_30', 'etiqueta' => 'Más de 30 días', 'min' => 31, 'max' => null, 'color' => '#dc3545'],
        ];

        $distPagadas = [];
        $pendientesAntiguedad = [];
        foreach ($rangosDef as $r) {
            $distPagadas[$r['clave']] = [
                'etiqueta'   => $r['etiqueta'],
                'color'      => $r['color'],
                'cantidad'   => 0,
                'porcentaje' => 0.0,
            ];
            $pendientesAntiguedad[$r['clave']] = [
                'etiqueta'        => $r['etiqueta'],
                'color'           => $r['color'],
                'cantidad'        => 0,
                'cant_devueltas'  => 0,
                'cant_en_tramite' => 0,
                'monto_total'     => 0.0,
                'departamentos'   => [],
            ];
        }

        $diasPagadas = [];
        $diasPendientes = [];
        $montoTotalPendientes = 0.0;
        $excluidosPagadas = 0;
        $excluidosPendientes = 0;
        $superan10 = 0;
        $superan20 = 0;
        $superan30 = 0;

        $porDepto = [];
        $detalleFacturas = [];

        foreach ($filas as $row) {
            $esPagada = ($row->estado_finanzas === PagoFactura::ESTADO_PAGADO);
            $esDevuelta = ($row->estado_finanzas === PagoFactura::ESTADO_DEVUELTO);
            $recep = $row->fecha_recepcion ? Carbon::parse($row->fecha_recepcion) : null;
            $pago  = $row->fecha_pago_factura ? Carbon::parse($row->fecha_pago_factura) : null;
            $fFact = $row->fecha_factura ? Carbon::parse($row->fecha_factura) : null;
            $monto = (float) $row->monto_factura;

            $diasDesdeFactura = null;
            $diasFacturaTotal = null;
            if ($fFact) {
                if (!$esPagada) {
                    $diffFact = $fFact->copy()->startOfDay()->diffInDays($hoy, false);
                    if ($diffFact >= 0) {
                        $diasDesdeFactura = (int) $diffFact;
                        $diasFacturaTotal = (int) $diffFact;
                    }
                } elseif ($pago) {
                    $diffFactPago = $fFact->copy()->startOfDay()->diffInDays($pago->copy()->startOfDay(), false);
                    if ($diffFactPago >= 0) {
                        $diasFacturaTotal = (int) $diffFactPago;
                    }
                }
            }

            $diasTranscurridos = null;

            if ($esPagada) {
                if (!$recep || !$pago) {
                    $excluidosPagadas++;
                } else {
                    $diff = $recep->copy()->startOfDay()->diffInDays($pago->copy()->startOfDay(), false);
                    if ($diff < 0) {
                        $excluidosPagadas++;
                    } else {
                        $diasTranscurridos = (int) $diff;
                        $diasPagadas[] = $diasTranscurridos;

                        foreach ($rangosDef as $r) {
                            if ($diasTranscurridos >= $r['min'] && ($r['max'] === null || $diasTranscurridos <= $r['max'])) {
                                $distPagadas[$r['clave']]['cantidad']++;
                                break;
                            }
                        }

                        $dep = $row->departamento;
                        if (!isset($porDepto[$dep])) {
                            $porDepto[$dep] = ['departamento' => $dep, 'cant_pagadas' => 0, 'suma_dias' => 0, 'max_dias' => 0];
                        }
                        $porDepto[$dep]['cant_pagadas']++;
                        $porDepto[$dep]['suma_dias'] += $diasTranscurridos;
                        if ($diasTranscurridos > $porDepto[$dep]['max_dias']) {
                            $porDepto[$dep]['max_dias'] = $diasTranscurridos;
                        }
                    }
                }
            } else {
                if (!$fFact) {
                    $excluidosPendientes++;
                } else {
                    $diff = $fFact->copy()->startOfDay()->diffInDays($hoy, false);
                    if ($diff < 0) {
                        $excluidosPendientes++;
                    } else {
                        $diasTranscurridos = (int) $diff;
                        $diasPendientes[] = $diasTranscurridos;
                        $montoTotalPendientes += $monto;

                        if ($diasTranscurridos > 10) $superan10++;
                        if ($diasTranscurridos > 20) $superan20++;
                        if ($diasTranscurridos > 30) $superan30++;

                        foreach ($rangosDef as $r) {
                            if ($diasTranscurridos >= $r['min'] && ($r['max'] === null || $diasTranscurridos <= $r['max'])) {
                                $pendientesAntiguedad[$r['clave']]['cantidad']++;
                                $pendientesAntiguedad[$r['clave']]['monto_total'] += $monto;
                                if ($esDevuelta) {
                                    $pendientesAntiguedad[$r['clave']]['cant_devueltas']++;
                                } else {
                                    $pendientesAntiguedad[$r['clave']]['cant_en_tramite']++;
                                }
                                $dep = $row->departamento;
                                if (!isset($pendientesAntiguedad[$r['clave']]['departamentos'][$dep])) {
                                    $pendientesAntiguedad[$r['clave']]['departamentos'][$dep] = 0;
                                }
                                $pendientesAntiguedad[$r['clave']]['departamentos'][$dep]++;
                                break;
                            }
                        }
                    }
                }
            }

            $detalleFacturas[] = [
                'id_pago'         => (int) $row->id_pago,
                'departamento'    => $row->departamento,
                'numero_oficio'   => (string) $row->numero_oficio,
                'numero_orden'    => (string) $row->numero_orden,
                'numero_factura'  => (string) $row->numero_factura,
                'rut_proveedor'   => (string) $row->rut_proveedor,
                'razon_social'    => (string) $row->razon_social,
                'monto_factura'      => $monto,
                'fecha_factura'      => $fFact ? $fFact->format('d-m-Y') : '-',
                'dias_desde_factura' => $diasDesdeFactura,
                'dias_factura_total' => $diasFacturaTotal,
                'fecha_recepcion'    => $recep ? $recep->format('d-m-Y H:i') : '-',
                'fecha_pago'      => ($esPagada && $pago) ? $pago->format('d-m-Y') : '',
                'dias'            => $diasTranscurridos,
                'es_pagada'          => $esPagada,
                'es_devuelta'        => $esDevuelta,
                'factura_anulada'    => (bool) $row->factura_anulada,
                'estado_codigo'      => $row->estado_finanzas,
                'estado_label'    => PagoFactura::ESTADOS_FINANZAS[$row->estado_finanzas] ?? $row->estado_finanzas,
            ];
        }

        $totalPagadasValidas = count($diasPagadas);
        foreach ($distPagadas as &$dp) {
            $dp['porcentaje'] = $totalPagadasValidas > 0 ? round(($dp['cantidad'] / $totalPagadasValidas) * 100, 1) : 0.0;
        }
        unset($dp);

        foreach ($pendientesAntiguedad as &$pa) {
            $depList = [];
            foreach ($pa['departamentos'] as $depNom => $depCant) {
                $depList[] = $depNom . ' (' . $depCant . ')';
            }
            $pa['departamentos_texto'] = !empty($depList) ? implode(', ', $depList) : '-';
            unset($pa['departamentos']);
        }
        unset($pa);

        $deptosComparativo = array_values(array_map(function ($d) {
            return [
                'departamento' => $d['departamento'],
                'cant_pagadas' => $d['cant_pagadas'],
                'promedio_dias'=> round($d['suma_dias'] / $d['cant_pagadas'], 1),
                'max_dias'     => $d['max_dias'],
            ];
        }, $porDepto));

        usort($deptosComparativo, function ($a, $b) {
            return strnatcasecmp((string) $a['departamento'], (string) $b['departamento']);
        });

        // Evolución mensual del tiempo promedio de pago (agrupado por fecha_pago_factura en el año seleccionado)
        $evolucionMensualTiempos = $this->obtenerEvolucionMensualTiempos($request, $anioEvolucion);

        // Ordenar detalle inicialmente desde la factura pendiente con mayor antigüedad
        usort($detalleFacturas, function ($a, $b) {
            if ($a['es_pagada'] !== $b['es_pagada']) {
                return $a['es_pagada'] ? 1 : -1;
            }
            return ($b['dias'] ?? -1) <=> ($a['dias'] ?? -1);
        });

        return [
            'kpis' => [
                'promedio_pagadas'    => $totalPagadasValidas > 0 ? round(array_sum($diasPagadas) / $totalPagadasValidas, 1) : null,
                'menor_tiempo'        => $totalPagadasValidas > 0 ? min($diasPagadas) : null,
                'mayor_tiempo'        => $totalPagadasValidas > 0 ? max($diasPagadas) : null,
                'incluidos_pagadas'   => $totalPagadasValidas,
                'excluidos_pagadas'   => $excluidosPagadas,
                'promedio_pendientes'   => count($diasPendientes) > 0 ? round(array_sum($diasPendientes) / count($diasPendientes), 1) : null,
                'max_dias_pendientes'   => count($diasPendientes) > 0 ? max($diasPendientes) : null,
                'monto_total_pendientes'=> $montoTotalPendientes,
                'incluidos_pendientes'  => count($diasPendientes),
                'excluidos_pendientes'=> $excluidosPendientes,
                'superan_10'          => $superan10,
                'superan_20'          => $superan20,
                'superan_30'          => $superan30,
            ],
            'distribucion_rangos'   => array_values($distPagadas),
            'por_departamento'      => $deptosComparativo,
            'evolucion_mensual'     => $evolucionMensualTiempos,
            'pendientes_antiguedad' => array_values($pendientesAntiguedad),
            'detalle_facturas'      => $detalleFacturas,
        ];
    }

    /**
     * Evolución mensual (Ene-Dic) del tiempo promedio de pago agrupado por fecha_pago_factura.
     */
    private function obtenerEvolucionMensualTiempos(Request $request, int $anio): array
    {
        $pagadas = $this->queryBaseFacturas($request, false)
            ->where('pf.estado_finanzas', PagoFactura::ESTADO_PAGADO)
            ->whereNotNull('pf.created_at')
            ->whereNotNull('pfin.fecha_pago_factura')
            ->whereYear('pfin.fecha_pago_factura', $anio)
            ->select([
                'pf.created_at as fecha_recepcion',
                'pfin.fecha_pago_factura',
            ])
            ->get();

        $mesesNombre = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
        ];

        $acum = [];
        foreach ($mesesNombre as $m => $nombre) {
            $acum[$m] = ['mes' => $m, 'etiqueta' => $nombre, 'suma' => 0, 'cant' => 0];
        }

        foreach ($pagadas as $row) {
            $recep = Carbon::parse($row->fecha_recepcion)->startOfDay();
            $pago  = Carbon::parse($row->fecha_pago_factura)->startOfDay();
            $diff  = $recep->diffInDays($pago, false);
            if ($diff >= 0) {
                $m = (int) $pago->month;
                $acum[$m]['suma'] += $diff;
                $acum[$m]['cant']++;
            }
        }

        return array_values(array_map(function ($item) {
            return [
                'mes'           => $item['mes'],
                'etiqueta'      => $item['etiqueta'],
                'promedio_dias' => $item['cant'] > 0 ? round($item['suma'] / $item['cant'], 1) : null,
                'cantidad'      => $item['cant'],
            ];
        }, $acum));
    }
}
