@extends('layouts.admin')

@section('content')
    <style>
        .kpi-card {
            border-radius: 8px;
            border: 1px solid #e3e6f0;
            transition: transform .15s ease, box-shadow .15s ease;
            overflow: hidden;
        }
        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 .35rem .85rem rgba(0,0,0,.09) !important;
        }
        .kpi-icon-box {
            width: 46px;
            height: 46px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .chart-container-md {
            position: relative;
            height: 300px;
            width: 100%;
        }
        .chart-container-sm {
            position: relative;
            height: 250px;
            width: 100%;
        }
        #tablaRankingDeptos thead th {
            cursor: pointer;
            user-select: none;
            white-space: nowrap;
        }
        #tablaRankingDeptos thead th:hover {
            background-color: #2c3e50 !important;
        }
        .dashboard-loading {
            opacity: .55;
            pointer-events: none;
        }
    </style>

    <div class="container-fluid px-4 pt-2 pb-4" id="dashboardFinanzasContainer">
        {{-- ENCABEZADO EJECUTIVO --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <div>
                <h2 class="mb-0 font-weight-bold" style="font-size: 24px; color: #1a3b6e;">
                    <i class="bi bi-graph-up-arrow mr-2"></i>DASHBOARD EJECUTIVO – GESTIÓN FINANCIERA DE FACTURAS
                </h2>
                <div class="text-muted" style="font-size: 14px;">
                    Dirección de Logística – Departamento de Finanzas L.8
                </div>
            </div>
            <div class="mt-2 mt-md-0">
                <span class="badge badge-light border px-3 py-2 text-secondary" id="badgeActualizacionDash" style="font-size: 12px;">
                    <i class="bi bi-clock mr-1"></i> Datos en tiempo real desde PostgreSQL
                </span>
            </div>
        </div>

        {{-- 1. FILTROS GENERALES --}}
        <div class="card card-outline card-primary mb-3 shadow-sm">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold mb-0" style="font-size: 15px;">
                    <i class="bi bi-funnel-fill mr-1 text-primary"></i> Filtros Generales de Análisis
                </h3>
            </div>
            <div class="card-body py-3">
                <form id="formFiltrosDashboard" method="GET" action="{{ route('pago_factura.dashboard') }}">
                    <div class="row align-items-end">
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Fecha desde</label>
                            <input type="date" name="fecha_desde" id="fltFechaDesde" class="form-control form-control-sm" value="{{ request('fecha_desde') }}">
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Fecha hasta</label>
                            <input type="date" name="fecha_hasta" id="fltFechaHasta" class="form-control form-control-sm" value="{{ request('fecha_hasta') }}">
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Departamento remitente</label>
                            <select name="departamento_id" id="fltDepartamento" class="form-control form-control-sm">
                                <option value="">-- Todos --</option>
                                @foreach ($departamentos as $dep)
                                    <option value="{{ $dep->id }}" {{ (string) request('departamento_id') === (string) $dep->id ? 'selected' : '' }}>
                                        {{ $dep->detalle }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Estado de factura</label>
                            <select name="estado_finanzas" id="fltEstado" class="form-control form-control-sm">
                                <option value="">-- Todos --</option>
                                @foreach ($estadosFiltro as $clave => $etiqueta)
                                    <option value="{{ $clave }}" {{ request('estado_finanzas') === $clave ? 'selected' : '' }}>
                                        {{ $etiqueta }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Tipo de documento</label>
                            <select name="tipo_documento_id" id="fltTipoDoc" class="form-control form-control-sm">
                                <option value="">-- Todos --</option>
                                @foreach ($tiposDocumento as $idTipo => $nombreTipo)
                                    <option value="{{ $idTipo }}" {{ (string) request('tipo_documento_id') === (string) $idTipo ? 'selected' : '' }}>
                                        {{ $nombreTipo }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Modalidad de compra</label>
                            <select name="modalidad" id="fltModalidad" class="form-control form-control-sm">
                                <option value="">-- Todas --</option>
                                @foreach ($modalidades as $mod)
                                    <option value="{{ $mod }}" {{ request('modalidad') === $mod ? 'selected' : '' }}>
                                        {{ $mod }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">RUT Proveedor</label>
                            <input type="text" name="rut_proveedor" id="fltRutProveedor" class="form-control form-control-sm"
                                placeholder="Ej: 76123456-K" value="{{ request('rut_proveedor') }}">
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Factoring</label>
                            <select name="factoring" id="fltFactoring" class="form-control form-control-sm">
                                <option value="">-- Todos --</option>
                                <option value="SI" {{ request('factoring') === 'SI' ? 'selected' : '' }}>SI (Con Factoring)</option>
                                <option value="NO" {{ request('factoring') === 'NO' ? 'selected' : '' }}>NO (Sin Factoring)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mt-2">
                        <div class="col-md-7 small text-muted d-flex align-items-center mb-2 mb-md-0">
                            <i class="bi bi-info-circle mr-1 text-info"></i>
                            Los indicadores de recepción utilizan la <strong>Fecha del Oficio</strong> y los de pago utilizan la <strong>Fecha de Pago en Finanzas</strong>.
                        </div>
                        <div class="col-md-5 text-right">
                            <button type="submit" class="btn btn-primary btn-sm mr-1" id="btnFiltrarDash">
                                <i class="bi bi-search mr-1"></i> FILTRAR
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm mr-1" id="btnLimpiarDash">
                                <i class="bi bi-arrow-counterclockwise mr-1"></i> LIMPIAR FILTROS
                            </button>
                            <a href="{{ route('pago_factura.exportar_excel') }}" id="btnExportarDash" class="btn btn-success btn-sm">
                                <i class="bi bi-file-earmark-excel-fill mr-1"></i> EXPORTAR INFORMACIÓN
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- 2. TARJETAS EJECUTIVAS KPI (A - H) --}}
        <div class="row">
            {{-- A. Total Facturas Recibidas --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card kpi-card shadow-sm h-100 border-left-info" style="border-left: 4px solid #17a2b8;">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">A. Total Facturas Recibidas</div>
                            <div class="h3 font-weight-bold mb-1 text-dark" id="kpiTotalRecibidas">0</div>
                            <div class="small" id="kpiVariacionRecibidas">-</div>
                        </div>
                        <div class="kpi-icon-box bg-info text-white"><i class="bi bi-files"></i></div>
                    </div>
                </div>
            </div>

            {{-- B. Monto Total Facturado --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card kpi-card shadow-sm h-100" style="border-left: 4px solid #1a3b6e;">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">B. Monto Total Facturado</div>
                            <div class="h4 font-weight-bold mb-1 text-dark" id="kpiMontoFacturado">$ 0</div>
                            <div class="small text-muted">Suma de facturas remitidas</div>
                        </div>
                        <div class="kpi-icon-box text-white" style="background-color: #1a3b6e;"><i class="bi bi-cash-coin"></i></div>
                    </div>
                </div>
            </div>

            {{-- C. Facturas Pagadas --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card kpi-card shadow-sm h-100" style="border-left: 4px solid #28a745;">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">C. Facturas Pagadas</div>
                            <div class="h3 font-weight-bold mb-1 text-success" id="kpiFacturasPagadas">0</div>
                            <div class="small text-muted" id="kpiPctPagadas">0% del total recibido</div>
                        </div>
                        <div class="kpi-icon-box bg-success text-white"><i class="bi bi-check2-circle"></i></div>
                    </div>
                </div>
            </div>

            {{-- D. Monto Total Pagado --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card kpi-card shadow-sm h-100" style="border-left: 4px solid #20c997;">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">D. Monto Total Pagado</div>
                            <div class="h4 font-weight-bold mb-1 text-success" id="kpiMontoPagado">$ 0</div>
                            <div class="small text-muted">Pagos efectivos en período</div>
                        </div>
                        <div class="kpi-icon-box text-white" style="background-color: #20c997;"><i class="bi bi-wallet2"></i></div>
                    </div>
                </div>
            </div>

            {{-- E. Facturas Pendientes --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card kpi-card shadow-sm h-100" style="border-left: 4px solid #ffc107;">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">E. Facturas Pendientes</div>
                            <div class="h3 font-weight-bold mb-1 text-warning" id="kpiFacturasPendientes">0</div>
                            <div class="small text-muted" id="kpiPctPendientes">0% pendiente de revisión</div>
                        </div>
                        <div class="kpi-icon-box bg-warning text-dark"><i class="bi bi-hourglass-split"></i></div>
                    </div>
                </div>
            </div>

            {{-- F. Monto Pendiente --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card kpi-card shadow-sm h-100" style="border-left: 4px solid #fd7e14;">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">F. Monto Pendiente</div>
                            <div class="h4 font-weight-bold mb-1" style="color: #d96506;" id="kpiMontoPendiente">$ 0</div>
                            <div class="small text-muted">Facturas aún no pagadas</div>
                        </div>
                        <div class="kpi-icon-box text-white" style="background-color: #fd7e14;"><i class="bi bi-exclamation-circle"></i></div>
                    </div>
                </div>
            </div>

            {{-- G. Facturas Devueltas --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card kpi-card shadow-sm h-100" style="border-left: 4px solid #dc3545;">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">G. Facturas Devueltas</div>
                            <div class="h3 font-weight-bold mb-1 text-danger" id="kpiFacturasDevueltas">0</div>
                            <div class="small text-muted" id="kpiPctDevueltas">0% devueltas actualmente</div>
                        </div>
                        <div class="kpi-icon-box bg-danger text-white"><i class="bi bi-arrow-return-left"></i></div>
                    </div>
                </div>
            </div>

            {{-- H. Facturas Revisadas sin Observaciones --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card kpi-card shadow-sm h-100" style="border-left: 4px solid #007bff;">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">H. Revisadas sin Observaciones</div>
                            <div class="h3 font-weight-bold mb-1 text-primary" id="kpiFacturasRevisadas">0</div>
                            <div class="small text-muted" id="kpiPctRevisadas">0% listas para pago</div>
                        </div>
                        <div class="kpi-icon-box bg-primary text-white"><i class="bi bi-clipboard2-check"></i></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- =================================================================================
             NUEVA SECCIÓN: ANÁLISIS DE TIEMPOS DE TRAMITACIÓN Y PERMANENCIA DE FACTURAS
             ================================================================================= --}}
        <div class="card card-outline card-primary shadow-sm mb-3">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h3 class="card-title font-weight-bold mb-0" style="font-size: 16px; color: #1a3b6e;">
                        <i class="bi bi-hourglass-split mr-2 text-primary"></i>ANÁLISIS DE TIEMPOS DE TRAMITACIÓN Y PERMANENCIA DE FACTURAS
                    </h3>
                    <div class="text-muted small">Control de oportunidad de pago y antigüedad de obligaciones pendientes.</div>
                </div>
            </div>
            <div class="card-body">
                {{-- COMPARACIÓN VISUAL: PANEL A (FACTURAS PAGADAS) vs PANEL B (FACTURAS PENDIENTES) --}}
                <div class="row mb-3">
                    {{-- PANEL A: TIEMPO TOTAL DE TRAMITACIÓN --}}
                    <div class="col-lg-6 mb-3 mb-lg-0">
                        <div class="border rounded p-3 h-100" style="background-color: #f4fbf6; border-left: 5px solid #28a745 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-success px-2 py-1" style="font-size: 12px;">PANEL A: FACTURAS PAGADAS</span>
                                <span class="small text-muted">Tiempo cerrado hasta pago efectivo</span>
                            </div>
                            <h5 class="font-weight-bold text-dark mb-1" style="font-size: 15px;">TIEMPO TOTAL DE TRAMITACIÓN</h5>
                            <p class="small text-muted mb-3">
                                Días transcurridos desde la <strong>primera recepción en Finanzas</strong> hasta la <strong>fecha de pago efectivo</strong>.
                            </p>
                            <div class="row text-center">
                                <div class="col-6 col-sm-3 mb-2">
                                    <div class="p-2 bg-white rounded border h-100">
                                        <div class="text-muted font-weight-bold" style="font-size: 11px;">Promedio</div>
                                        <div class="h4 font-weight-bold text-success mb-0 mt-1" id="anaPromPagadas">-</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3 mb-2">
                                    <div class="p-2 bg-white rounded border h-100">
                                        <div class="text-muted font-weight-bold" style="font-size: 11px;">Menor Tiempo</div>
                                        <div class="h4 font-weight-bold text-primary mb-0 mt-1" id="anaMinPagadas">-</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3 mb-2">
                                    <div class="p-2 bg-white rounded border h-100">
                                        <div class="text-muted font-weight-bold" style="font-size: 11px;">Mayor Tiempo</div>
                                        <div class="h4 font-weight-bold text-danger mb-0 mt-1" id="anaMaxPagadas">-</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3 mb-2">
                                    <div class="p-2 bg-white rounded border h-100">
                                        <div class="text-muted font-weight-bold" style="font-size: 11px;">Fact. Consideradas</div>
                                        <div class="h4 font-weight-bold text-dark mb-0 mt-1" id="anaCantPagadas">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="small text-muted mt-1" id="anaExcluidosPagadas"></div>
                        </div>
                    </div>

                    {{-- PANEL B: ANTIGÜEDAD DE FACTURAS PENDIENTES DE PAGO --}}
                    <div class="col-lg-6">
                        <div class="border rounded p-3 h-100" style="background-color: #fffaf2; border-left: 5px solid #fd7e14 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge px-2 py-1 text-white" style="background-color: #fd7e14; font-size: 12px;">PANEL B: FACTURAS PENDIENTES</span>
                                <span class="small text-muted">Tiempo en curso hasta hoy</span>
                            </div>
                            <h5 class="font-weight-bold text-dark mb-1" style="font-size: 15px;">ANTIGÜEDAD DE FACTURAS PENDIENTES DE PAGO</h5>
                            <p class="small text-muted mb-3">
                                Días transcurridos desde la <strong>fecha de emisión de la factura hasta hoy</strong> (incluye devueltas sin pago efectivo).
                            </p>
                            <div class="row text-center">
                                <div class="col-6 col-sm-3 mb-2">
                                    <div class="p-2 bg-white rounded border h-100">
                                        <div class="text-muted font-weight-bold" style="font-size: 11px;">Prom. Pendientes</div>
                                        <div class="h4 font-weight-bold mb-0 mt-1" style="color: #d96506;" id="anaPromPendientes">-</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3 mb-2">
                                    <div class="p-2 bg-white rounded border h-100">
                                        <div class="text-muted font-weight-bold" style="font-size: 11px;">Mayor Antigüedad</div>
                                        <div class="h4 font-weight-bold text-danger mb-0 mt-1" id="anaMaxPendientes">-</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3 mb-2">
                                    <div class="p-2 bg-white rounded border h-100">
                                        <div class="text-muted font-weight-bold" style="font-size: 11px;">Total Pendientes</div>
                                        <div class="h4 font-weight-bold text-dark mb-0 mt-1" id="anaCantPendientes">0</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3 mb-2">
                                    <div class="p-2 bg-white rounded border h-100">
                                        <div class="text-muted font-weight-bold" style="font-size: 11px;">Monto Pendiente</div>
                                        <div class="h6 font-weight-bold text-dark mb-0 mt-2" id="anaMontoPendientes">$ 0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="small text-muted mt-1" id="anaExcluidosPendientes"></div>
                        </div>
                    </div>
                </div>

                {{-- RANGOS DE ANTIGÜEDAD DE PENDIENTES & GRÁFICO COMPARATIVO --}}
                <div class="row mb-3">
                    <div class="col-lg-5 mb-3 mb-lg-0">
                        <div class="border rounded p-3 h-100">
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 14px;">
                                <i class="bi bi-list-check mr-1 text-warning"></i> PENDIENTES POR RANGO DE ANTIGÜEDAD
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                                    <thead class="thead-light text-center">
                                        <tr>
                                            <th>Tramo</th>
                                            <th>Cant.</th>
                                            <th>Devueltas</th>
                                            <th>Monto Pendiente</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyAnaRangosPendientes"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="border rounded p-3 h-100">
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 14px;">
                                <i class="bi bi-bar-chart-fill mr-1 text-primary"></i> DISTRIBUCIÓN DE FACTURAS SEGÚN TIEMPO DE TRAMITACIÓN Y ANTIGÜEDAD
                            </h6>
                            <div class="chart-container-sm" style="height: 245px;">
                                <canvas id="chartComparativoTiempos"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TABLA 7: FACTURAS QUE REQUIEREN ATENCIÓN Y SEGUIMIENTO --}}
                <div class="border rounded p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-1 mb-md-0" style="font-size: 14px;">
                            <i class="bi bi-exclamation-triangle-fill mr-1 text-danger"></i> FACTURAS QUE REQUIEREN ATENCIÓN Y SEGUIMIENTO (PENDIENTES DE PAGO)
                        </h6>
                        <div class="small">
                            <span class="badge mr-1" style="background-color: #fff9db; color: #333; border: 1px solid #e6dbb9;">&gt; 10 días</span>
                            <span class="badge mr-1" style="background-color: #ffe5cc; color: #333; border: 1px solid #f0c294;">&gt; 20 días</span>
                            <span class="badge" style="background-color: #f8d7da; color: #721c24; border: 1px solid #f1b0b7;">&gt; 30 días</span>
                        </div>
                    </div>
                    <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                        <table class="table table-sm table-bordered table-hover mb-0" style="font-size: 12px;">
                            <thead style="background-color: #1a3b6e; color: #fff; position: sticky; top: 0; z-index: 2;">
                                <tr class="text-center">
                                    <th>1. Departamento Remitente</th>
                                    <th>2. N° Oficio</th>
                                    <th>3. N° Orden de Compra</th>
                                    <th>4. N° Factura</th>
                                    <th>5. Razón Social</th>
                                    <th>6. Fecha Factura</th>
                                    <th>7. Fecha de recepción L.8.</th>
                                    <th>8. Días Pendientes</th>
                                    <th>9. Factura Anulada (SI/NO)</th>
                                    <th>10. Estado Actual</th>
                                    <th>11. Monto Factura</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyFacturasAtencion"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- =================================================================================
             NUEVA SECCIÓN: TIEMPOS DE TRAMITACIÓN Y PAGO DE FACTURAS
             ================================================================================= --}}
        <div class="card card-outline card-navy shadow-sm mb-3" style="border-top: 3px solid #1a3b6e;">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold mb-0" style="font-size: 16px; color: #1a3b6e;">
                    <i class="bi bi-stopwatch-fill mr-2 text-primary"></i>TIEMPOS DE TRAMITACIÓN Y PAGO DE FACTURAS
                </h3>
                <span class="small text-muted">
                    Recepción en Finanzas (<code>created_at</code> al remitir a pago) → Fecha de Pago de Factura
                </span>
            </div>
            <div class="card-body">
                {{-- 6 & 7. DISTRIBUCIÓN POR DÍAS DE TRAMITACIÓN & PROMEDIO POR DEPARTAMENTO --}}
                <div class="row mt-2">
                    <div class="col-lg-6 mb-3">
                        <div class="border rounded p-3 h-100">
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 14px;">
                                <i class="bi bi-bar-chart-steps mr-1 text-success"></i> CANTIDAD DE FACTURAS SEGÚN DÍAS DE TRAMITACIÓN (PAGADAS)
                            </h6>
                            <div class="chart-container-sm" style="height: 260px;">
                                <canvas id="chartDistribucionTiempos"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-3">
                        <div class="border rounded p-3 h-100">
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 14px;">
                                <i class="bi bi-building mr-1 text-primary"></i> PROMEDIO DE DÍAS DE PAGO POR DEPARTAMENTO
                            </h6>
                            <div class="chart-container-sm" style="height: 260px;">
                                <canvas id="chartTiemposDepartamento"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 8 & 9. EVOLUCIÓN MENSUAL DE TIEMPOS & CONTROL DE PENDIENTES POR ANTIGÜEDAD --}}
                <div class="row">
                    <div class="col-lg-5 mb-3">
                        <div class="border rounded p-3 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 14px;">
                                    <i class="bi bi-graph-up mr-1 text-info"></i> EVOLUCIÓN MENSUAL DEL TIEMPO PROMEDIO DE PAGO
                                </h6>
                                <span class="badge badge-info" id="badgeAnioTiempos">{{ $anioDefault }}</span>
                            </div>
                            <div class="chart-container-sm" style="height: 255px;">
                                <canvas id="chartEvolucionTiempos"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7 mb-3">
                        <div class="border rounded p-3 h-100">
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 14px;">
                                <i class="bi bi-hourglass-bottom mr-1 text-danger"></i> FACTURAS PENDIENTES DE PAGO POR ANTIGÜEDAD (DESDE RECEPCIÓN)
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-hover mb-0" style="font-size: 12px;">
                                    <thead class="thead-light text-center">
                                        <tr>
                                            <th>Tramo Antigüedad</th>
                                            <th>Total Pend.</th>
                                            <th>En Trámite</th>
                                            <th>Devueltas (Subsanación)</th>
                                            <th>Monto Total Pendiente</th>
                                            <th>Departamentos Remitentes</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyPendientesTiempos"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 10. TABLA DETALLADA DE TIEMPOS DE PAGO POR FACTURA --}}
                <div class="border rounded p-3 mt-1">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-2 mb-md-0" style="font-size: 14px;">
                            <i class="bi bi-table mr-1 text-primary"></i> DETALLE DE TIEMPOS DE TRAMITACIÓN POR FACTURA
                        </h6>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <input type="text" id="fltDetDepto" class="form-control form-control-sm" style="width: 155px;" placeholder="Filtrar Depto...">
                            <input type="text" id="fltDetOficio" class="form-control form-control-sm" style="width: 120px;" placeholder="N° Oficio...">
                            <input type="text" id="fltDetFactura" class="form-control form-control-sm" style="width: 120px;" placeholder="N° Factura...">
                            <select id="fltDetEstado" class="form-control form-control-sm" style="width: 170px;">
                                <option value="">-- Todos los estados --</option>
                                @foreach ($estadosFiltro as $clave => $etiqueta)
                                    <option value="{{ $clave }}">{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-bordered table-hover mb-0" id="tablaDetalleTiempos" style="font-size: 12px;">
                            <thead style="background-color: #1a3b6e; color: #fff; position: sticky; top: 0; z-index: 2;">
                                <tr class="text-center">
                                    <th data-col="departamento" style="cursor:pointer;">Departamento <i class="bi bi-arrow-down-up small"></i></th>
                                    <th data-col="numero_oficio" style="cursor:pointer;">N° Oficio <i class="bi bi-arrow-down-up small"></i></th>
                                    <th>N° Orden Compra</th>
                                    <th data-col="numero_factura" style="cursor:pointer;">N° Factura <i class="bi bi-arrow-down-up small"></i></th>
                                    <th>RUT Proveedor</th>
                                    <th>Razón Social</th>
                                    <th>Fecha Factura</th>
                                    <th>Recepción Finanzas (L.8)</th>
                                    <th>Fecha Pago Efectivo</th>
                                    <th data-col="dias_factura_total" style="cursor:pointer;">Días Transcurridos <i class="bi bi-arrow-down-up small"></i></th>
                                    <th>Factura Anulada (SI/NO)</th>
                                    <th data-col="estado_label" style="cursor:pointer;">Estado Actual <i class="bi bi-arrow-down-up small"></i></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyDetalleTiempos"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. DISTRIBUCIÓN DE ESTADOS & 4. MONTOS POR DEPARTAMENTO --}}
        <div class="row">
            <div class="col-lg-5 mb-3">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white py-2">
                        <h3 class="card-title font-weight-bold text-dark" style="font-size: 15px;">
                            <i class="bi bi-pie-chart-fill mr-1 text-primary"></i> DISTRIBUCIÓN DE FACTURAS SEGÚN ESTADO ACTUAL
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container-sm">
                            <canvas id="chartDistribucionEstados"></canvas>
                        </div>
                        <div class="mt-3" id="resumenEstadosLista" style="font-size: 13px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7 mb-3">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white py-2">
                        <h3 class="card-title font-weight-bold text-dark" style="font-size: 15px;">
                            <i class="bi bi-bar-chart-fill mr-1 text-info"></i> MONTOS DE FACTURAS POR DEPARTAMENTO
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container-md" style="height: 340px;">
                            <canvas id="chartMontosDepartamento"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. EVOLUCIÓN MENSUAL DE FACTURAS Y PAGOS --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold text-dark mb-0" style="font-size: 15px;">
                    <i class="bi bi-graph-up mr-1 text-success"></i> EVOLUCIÓN MENSUAL DE FACTURAS Y PAGOS
                </h3>
                <div class="d-flex align-items-center mt-2 mt-sm-0">
                    <label for="fltAnioEvolucion" class="small font-weight-bold mb-0 mr-2">Año de consulta:</label>
                    <select id="fltAnioEvolucion" class="form-control form-control-sm" style="width: 110px;">
                        @foreach ($aniosDisponibles as $anioOpt)
                            <option value="{{ $anioOpt }}" {{ (int) $anioOpt === (int) $anioDefault ? 'selected' : '' }}>
                                {{ $anioOpt }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-7 mb-3 mb-lg-0">
                        <div class="small font-weight-bold text-muted mb-2 text-center">Montos Mensuales ($ CLP) – Recepción vs Pago Efectivo</div>
                        <div class="chart-container-sm">
                            <canvas id="chartEvolucionMontos"></canvas>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="small font-weight-bold text-muted mb-2 text-center">Cantidad Mensual de Facturas – Recibidas vs Pagadas</div>
                        <div class="chart-container-sm">
                            <canvas id="chartEvolucionCantidades"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 6. ANÁLISIS DE FACTORING & 7. ANTIGÜEDAD DE FACTURAS PENDIENTES --}}
        <div class="row">
            <div class="col-lg-6 mb-3">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white py-2">
                        <h3 class="card-title font-weight-bold text-dark" style="font-size: 15px;">
                            <i class="bi bi-building-check mr-1 text-primary"></i> DISTRIBUCIÓN DE PAGOS SEGÚN MODALIDAD (FACTORING)
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row text-center mb-3">
                            <div class="col-6">
                                <div class="p-2 rounded bg-light border">
                                    <div class="small font-weight-bold text-primary">Con Factoring (SI)</div>
                                    <div class="h5 font-weight-bold mb-0" id="factSiCant">0 fact.</div>
                                    <div class="small font-weight-bold text-dark" id="factSiMonto">$ 0</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded bg-light border">
                                    <div class="small font-weight-bold text-success">Sin Factoring (NO)</div>
                                    <div class="h5 font-weight-bold mb-0" id="factNoCant">0 fact.</div>
                                    <div class="small font-weight-bold text-dark" id="factNoMonto">$ 0</div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6 mb-2 mb-sm-0">
                                <div class="chart-container-sm" style="height: 210px;">
                                    <canvas id="chartFactoringDona"></canvas>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="chart-container-sm" style="height: 210px;">
                                    <canvas id="chartFactoringBarras"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-3">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white py-2">
                        <h3 class="card-title font-weight-bold text-dark" style="font-size: 15px;">
                            <i class="bi bi-clock-history mr-1 text-warning"></i> ANTIGÜEDAD DE FACTURAS PENDIENTES DE PAGO
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container-sm" style="height: 235px;">
                            <canvas id="chartAntiguedadPendientes"></canvas>
                        </div>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm table-bordered mb-0 text-center" style="font-size: 12px;">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Rango Antigüedad</th>
                                        <th>Pendiente Revisión</th>
                                        <th>Revisado sin Obs.</th>
                                        <th>Devueltas</th>
                                        <th>Total Facturas</th>
                                        <th>Monto Acumulado</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyAntiguedadResumen"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 8. INDICADORES DE GESTIÓN Y SEGUIMIENTO --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white py-2">
                <h3 class="card-title font-weight-bold text-dark mb-0" style="font-size: 15px;">
                    <i class="bi bi-speedometer2 mr-1 text-info"></i> INDICADORES DE GESTIÓN Y SEGUIMIENTO
                </h3>
            </div>
            <div class="card-body py-3">
                <div class="row text-center">
                    <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                        <div class="p-2 border rounded bg-light h-100">
                            <div class="small text-muted font-weight-bold">A. % Facturas Pagadas</div>
                            <div class="h4 font-weight-bold text-success mt-1 mb-0" id="gestPctPagadas">0%</div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                        <div class="p-2 border rounded bg-light h-100">
                            <div class="small text-muted font-weight-bold">B. % Devolución Actual</div>
                            <div class="h4 font-weight-bold text-danger mt-1 mb-0" id="gestPctDevolucion">0%</div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                        <div class="p-2 border rounded bg-light h-100">
                            <div class="small text-muted font-weight-bold">C. Monto Pendiente Pago</div>
                            <div class="h5 font-weight-bold text-dark mt-2 mb-0" id="gestMontoPendiente">$ 0</div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                        <div class="p-2 border rounded bg-light h-100">
                            <div class="small text-muted font-weight-bold">D. Tiempo Prom. Pago</div>
                            <div class="h4 font-weight-bold text-primary mt-1 mb-0" id="gestTiempoPago">-</div>
                            <div class="text-muted" style="font-size: 11px;" id="gestTiempoPagoDetalle"></div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                        <div class="p-2 border rounded bg-light h-100">
                            <div class="small text-muted font-weight-bold">E. Tiempo Prom. Revisión</div>
                            <div class="h4 font-weight-bold text-info mt-1 mb-0" id="gestTiempoRevision">-</div>
                            <div class="text-muted" style="font-size: 11px;" id="gestTiempoRevisionDetalle"></div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                        <div class="p-2 border rounded bg-light h-100">
                            <div class="small text-muted font-weight-bold">F. Eventos Devolución</div>
                            <div class="h4 font-weight-bold text-danger mt-1 mb-0" id="gestEventosDevolucion">0</div>
                            <div class="text-muted" style="font-size: 11px;" id="gestDevolActualDetalle"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 9. RANKING DE DEPARTAMENTOS --}}
        <div class="card card-outline card-dark shadow-sm">
            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold text-dark mb-0" style="font-size: 15px;">
                    <i class="bi bi-trophy-fill mr-1 text-warning"></i> RESUMEN DE GESTIÓN POR DEPARTAMENTO
                </h3>
                <span class="small text-muted">Haga clic en cualquier columna para ordenar</span>
            </div>
            <div class="card-body p-2">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped mb-0" id="tablaRankingDeptos" style="font-size: 13px;">
                        <thead style="background-color: #1a3b6e; color: #fff; text-align: center;">
                            <tr>
                                <th data-col="departamento">1. Departamento <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="cant_oficios">2. Cant. Oficios Remitidos <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="cant_facturas">3. Cant. Facturas Remitidas <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="monto_facturado">4. Monto Total Facturado <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="facturas_pagadas">5. Facturas Pagadas <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="monto_pagado">6. Monto Pagado <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="facturas_pendientes">7. Facturas Pendientes <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="monto_pendiente">8. Monto Pendiente <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="facturas_devueltas">9. Facturas Devueltas <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                                <th data-col="porcentaje_pago">10. % de Pago <i class="bi bi-arrow-down-up ml-1 small"></i></th>
                            </tr>
                        </thead>
                        <tbody id="tbodyRankingDeptos"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ url('plugins/chartjs/chart.min.js') }}"></script>
    <script @cspNonce>
        document.addEventListener('DOMContentLoaded', function () {
            var datosIniciales = @json($datosIniciales);
            var urlDatosDash   = '{{ route("pago_factura.dashboard.datos") }}';
            var urlExportar    = '{{ route("pago_factura.exportar_excel") }}';
            var container      = document.getElementById('dashboardFinanzasContainer');
            var formFiltros    = document.getElementById('formFiltrosDashboard');
            var selAnioEvol    = document.getElementById('fltAnioEvolucion');

            var rankingActual  = [];
            var ordenRanking   = { col: 'monto_facturado', dir: 'desc' };
            var detalleTiemposActual = [];
            var ordenDetalleTiempos  = { col: 'dias', dir: 'desc', inicial: true };

            var charts = {
                estados: null,
                deptos: null,
                evolMontos: null,
                evolCant: null,
                factoringDona: null,
                factoringBarras: null,
                antiguedad: null,
                distTiempos: null,
                deptosTiempos: null,
                evolTiempos: null,
                compTiempos: null
            };

            function clp(valor) {
                return '$ ' + Math.round(Number(valor) || 0).toLocaleString('de-DE');
            }

            // Plugin para mostrar valores legibles arriba de cada barra en Chart.js 4
            var barDataLabelsPlugin = {
                id: 'barDataLabelsPlugin',
                afterDatasetsDraw: function (chart, args, pluginOptions) {
                    if (!pluginOptions || pluginOptions.enabled === false) return;
                    var ctx = chart.ctx;
                    var esClp = !!pluginOptions.clp;
                    var esApilado = !!pluginOptions.stacked;
                    var fontSize = pluginOptions.fontSize || 12;

                    ctx.save();
                    ctx.font = '700 ' + fontSize + 'px "Source Sans Pro", Arial, sans-serif';
                    ctx.textAlign = 'center';

                    if (esApilado) {
                        var numPuntos = (chart.data.labels || []).length;
                        for (var idx = 0; idx < numPuntos; idx++) {
                            var suma = 0;
                            var topY = null;
                            var xPos = null;
                            chart.data.datasets.forEach(function (ds, dsIdx) {
                                var meta = chart.getDatasetMeta(dsIdx);
                                if (meta.hidden) return;
                                var val = Number(ds.data[idx] || 0);
                                suma += val;
                                var el = meta.data[idx];
                                if (el) {
                                    xPos = el.x;
                                    if (topY === null || el.y < topY) topY = el.y;
                                }
                            });
                            if (xPos !== null && topY !== null && suma > 0) {
                                var txtTotal = esClp ? clp(suma) : String(suma);
                                ctx.textBaseline = 'bottom';
                                ctx.lineWidth = 3;
                                ctx.strokeStyle = 'rgba(255,255,255,0.92)';
                                ctx.strokeText(txtTotal, xPos, topY - 5);
                                ctx.fillStyle = '#1a2744';
                                ctx.fillText(txtTotal, xPos, topY - 5);
                            }
                        }
                    } else {
                        chart.data.datasets.forEach(function (ds, dsIdx) {
                            var meta = chart.getDatasetMeta(dsIdx);
                            if (meta.hidden) return;
                            meta.data.forEach(function (bar, idx) {
                                var val = Number(ds.data[idx] || 0);
                                if (val <= 0 && !pluginOptions.mostrarCeros) return;
                                var texto = esClp ? clp(val) : val.toLocaleString('de-DE');
                                ctx.textBaseline = 'bottom';
                                ctx.lineWidth = 3;
                                ctx.strokeStyle = 'rgba(255,255,255,0.92)';
                                ctx.strokeText(texto, bar.x, bar.y - 5);
                                ctx.fillStyle = '#1a2744';
                                ctx.fillText(texto, bar.x, bar.y - 5);
                            });
                        });
                    }
                    ctx.restore();
                }
            };

            // Plugin para mostrar valores dentro de cada segmento de los gráficos de dona
            var doughnutDataLabelsPlugin = {
                id: 'doughnutDataLabelsPlugin',
                afterDatasetsDraw: function (chart) {
                    var ds = chart.data.datasets[0];
                    var meta = chart.getDatasetMeta(0);
                    if (!ds || !meta || !meta.data) return;

                    var total = 0;
                    ds.data.forEach(function (v, idx) {
                        if (chart.getDataVisibility(idx)) total += Number(v || 0);
                    });
                    if (total <= 0) return;

                    var ctx = chart.ctx;
                    ctx.save();
                    ctx.font = '700 13px "Source Sans Pro", Arial, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';

                    meta.data.forEach(function (arc, idx) {
                        if (!chart.getDataVisibility(idx)) return;
                        var val = Number(ds.data[idx] || 0);
                        if (val <= 0) return;

                        var angulo = Math.abs(arc.endAngle - arc.startAngle);
                        if (angulo < 0.14) return;

                        var midAngle = (arc.startAngle + arc.endAngle) / 2;
                        var midRadius = (arc.innerRadius + arc.outerRadius) / 2;
                        var x = arc.x + Math.cos(midAngle) * midRadius;
                        var y = arc.y + Math.sin(midAngle) * midRadius;

                        var pct = Math.round((val / total) * 100);
                        var texto = angulo >= 0.45 ? (val + ' (' + pct + '%)') : String(val);

                        var bgColor = Array.isArray(ds.backgroundColor) ? String(ds.backgroundColor[idx] || '').toLowerCase() : '';
                        ctx.fillStyle = (bgColor === '#ffc107') ? '#212529' : '#ffffff';
                        ctx.fillText(texto, x, y);
                    });
                    ctx.restore();
                }
            };

            function esc(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function destruirChart(key) {
                if (charts[key]) {
                    charts[key].destroy();
                    charts[key] = null;
                }
            }

            function renderizarKPIs(k) {
                document.getElementById('kpiTotalRecibidas').textContent     = (k.total_recibidas || 0).toLocaleString('de-DE');
                document.getElementById('kpiMontoFacturado').textContent     = clp(k.monto_total_facturado);
                document.getElementById('kpiFacturasPagadas').textContent    = (k.facturas_pagadas || 0).toLocaleString('de-DE');
                document.getElementById('kpiPctPagadas').textContent         = (k.pct_pagadas || 0) + '% del total recibido';
                document.getElementById('kpiMontoPagado').textContent        = clp(k.monto_total_pagado);
                document.getElementById('kpiFacturasPendientes').textContent = (k.facturas_pendientes || 0).toLocaleString('de-DE');
                document.getElementById('kpiPctPendientes').textContent      = (k.pct_pendientes || 0) + '% pendiente de revisión';
                document.getElementById('kpiMontoPendiente').textContent     = clp(k.monto_pendiente);
                document.getElementById('kpiFacturasDevueltas').textContent  = (k.facturas_devueltas || 0).toLocaleString('de-DE');
                document.getElementById('kpiPctDevueltas').textContent       = (k.pct_devueltas || 0) + '% devueltas actualmente';
                document.getElementById('kpiFacturasRevisadas').textContent  = (k.facturas_revisadas || 0).toLocaleString('de-DE');
                document.getElementById('kpiPctRevisadas').textContent       = (k.pct_revisadas || 0) + '% listas para pago';

                var elVar = document.getElementById('kpiVariacionRecibidas');
                if (k.variacion_recibidas) {
                    var v = k.variacion_recibidas;
                    var cls = v.tendencia === 'up' ? 'text-success' : (v.tendencia === 'down' ? 'text-danger' : 'text-muted');
                    var ico = v.tendencia === 'up' ? 'bi-arrow-up-right' : (v.tendencia === 'down' ? 'bi-arrow-down-right' : 'bi-dash');
                    var signo = v.porcentaje > 0 ? '+' : '';
                    elVar.innerHTML = '<span class="' + cls + ' font-weight-bold"><i class="bi ' + ico + '"></i> ' +
                                      signo + v.porcentaje + '%</span> <span class="text-muted">' + esc(v.etiqueta) + '</span>';
                } else {
                    elVar.innerHTML = '<span class="text-muted">Sin comparación disponible</span>';
                }
            }

            function renderizarEstados(dist) {
                destruirChart('estados');
                var ctx = document.getElementById('chartDistribucionEstados').getContext('2d');
                charts.estados = new Chart(ctx, {
                    type: 'doughnut',
                    plugins: [doughnutDataLabelsPlugin],
                    data: {
                        labels: dist.map(function (d) { return d.estado; }),
                        datasets: [{
                            data: dist.map(function (d) { return d.cantidad; }),
                            backgroundColor: dist.map(function (d) { return d.color; }),
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) {
                                        var item = dist[ctx.dataIndex];
                                        return ' ' + item.estado + ': ' + item.cantidad + ' (' + item.porcentaje + '%)';
                                    }
                                }
                            }
                        }
                    }
                });

                var html = '<div class="row">';
                dist.forEach(function (d) {
                    html += '<div class="col-6 mb-1 d-flex justify-content-between border-bottom pb-1">' +
                                '<span><span class="badge mr-1" style="background:' + d.color + ';">&nbsp;</span>' + esc(d.estado) + '</span>' +
                                '<strong>' + d.cantidad + ' (' + d.porcentaje + '%)</strong>' +
                            '</div>';
                });
                html += '</div>';
                document.getElementById('resumenEstadosLista').innerHTML = html;
            }

            function renderizarDeptos(deptos) {
                destruirChart('deptos');
                var ctx = document.getElementById('chartMontosDepartamento').getContext('2d');
                charts.deptos = new Chart(ctx, {
                    type: 'bar',
                    plugins: [barDataLabelsPlugin],
                    data: {
                        labels: deptos.map(function (d) { return d.departamento; }),
                        datasets: [
                            { label: 'Monto Remitido', data: deptos.map(function (d) { return d.monto_facturado; }), backgroundColor: '#1a3b6e' },
                            { label: 'Monto Pagado',   data: deptos.map(function (d) { return d.monto_pagado; }),    backgroundColor: '#28a745' },
                            { label: 'Monto Pendiente',data: deptos.map(function (d) { return d.monto_pendiente; }), backgroundColor: '#ffc107' }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 28 } },
                        plugins: {
                            legend: { position: 'top', labels: { font: { size: 12, weight: 'bold' } } },
                            barDataLabelsPlugin: { enabled: true, clp: true, fontSize: 12 },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) { return ' ' + ctx.dataset.label + ': ' + clp(ctx.raw); }
                                }
                            }
                        },
                        scales: {
                            x: { ticks: { font: { size: 12, weight: '600' } } },
                            y: {
                                beginAtZero: true,
                                ticks: { font: { size: 12 }, callback: function (v) { return clp(v); } }
                            }
                        }
                    }
                });
            }

            function renderizarEvolucion(ev) {
                destruirChart('evolMontos');
                destruirChart('evolCant');

                var ctxM = document.getElementById('chartEvolucionMontos').getContext('2d');
                charts.evolMontos = new Chart(ctxM, {
                    type: 'line',
                    data: {
                        labels: ev.map(function (x) { return x.etiqueta; }),
                        datasets: [
                            {
                                label: 'Monto Recibido (según Oficio)',
                                data: ev.map(function (x) { return x.monto_recibido; }),
                                borderColor: '#1a3b6e',
                                backgroundColor: 'rgba(26,59,110,0.1)',
                                fill: true,
                                tension: 0.3
                            },
                            {
                                label: 'Monto Pagado (según Fecha Pago)',
                                data: ev.map(function (x) { return x.monto_pagado; }),
                                borderColor: '#28a745',
                                backgroundColor: 'rgba(40,167,69,0.1)',
                                fill: true,
                                tension: 0.3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            tooltip: {
                                callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + clp(c.raw); } }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { callback: function (v) { return clp(v); } } }
                        }
                    }
                });

                var ctxC = document.getElementById('chartEvolucionCantidades').getContext('2d');
                charts.evolCant = new Chart(ctxC, {
                    type: 'bar',
                    plugins: [barDataLabelsPlugin],
                    data: {
                        labels: ev.map(function (x) { return x.etiqueta; }),
                        datasets: [
                            { label: 'Facturas Recibidas', data: ev.map(function (x) { return x.cant_recibidas; }), backgroundColor: '#17a2b8' },
                            { label: 'Facturas Pagadas',   data: ev.map(function (x) { return x.cant_pagadas; }),   backgroundColor: '#28a745' }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24 } },
                        plugins: {
                            legend: { labels: { font: { size: 12, weight: 'bold' } } },
                            barDataLabelsPlugin: { enabled: true, clp: false, fontSize: 12 }
                        },
                        scales: {
                            x: { ticks: { font: { size: 12, weight: '600' } } },
                            y: { beginAtZero: true, ticks: { precision: 0, font: { size: 12 } } }
                        }
                    }
                });
            }

            function renderizarFactoring(f) {
                document.getElementById('factSiCant').textContent  = f.con_factoring_cant + ' fact. (' + f.con_factoring_pct + '%)';
                document.getElementById('factSiMonto').textContent = clp(f.con_factoring_monto);
                document.getElementById('factNoCant').textContent  = f.sin_factoring_cant + ' fact. (' + f.sin_factoring_pct + '%)';
                document.getElementById('factNoMonto').textContent = clp(f.sin_factoring_monto);

                destruirChart('factoringDona');
                charts.factoringDona = new Chart(document.getElementById('chartFactoringDona').getContext('2d'), {
                    type: 'doughnut',
                    plugins: [doughnutDataLabelsPlugin],
                    data: {
                        labels: ['Con Factoring (SI)', 'Sin Factoring (NO)'],
                        datasets: [{
                            data: [f.con_factoring_cant, f.sin_factoring_cant],
                            backgroundColor: ['#007bff', '#28a745']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } }
                    }
                });

                destruirChart('factoringBarras');
                charts.factoringBarras = new Chart(document.getElementById('chartFactoringBarras').getContext('2d'), {
                    type: 'bar',
                    plugins: [barDataLabelsPlugin],
                    data: {
                        labels: ['Con Factoring', 'Sin Factoring'],
                        datasets: [{
                            label: 'Monto Pagado ($)',
                            data: [f.con_factoring_monto, f.sin_factoring_monto],
                            backgroundColor: ['#007bff', '#28a745']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 28 } },
                        plugins: {
                            legend: { display: false },
                            barDataLabelsPlugin: { enabled: true, clp: true, mostrarCeros: true, fontSize: 13 },
                            tooltip: { callbacks: { label: function (c) { return ' ' + clp(c.raw); } } }
                        },
                        scales: {
                            x: { ticks: { font: { size: 12, weight: '600' } } },
                            y: { beginAtZero: true, ticks: { font: { size: 12 }, callback: function (v) { return clp(v); } } }
                        }
                    }
                });
            }

            function renderizarAntiguedad(rangos) {
                destruirChart('antiguedad');
                var ctx = document.getElementById('chartAntiguedadPendientes').getContext('2d');
                charts.antiguedad = new Chart(ctx, {
                    type: 'bar',
                    plugins: [barDataLabelsPlugin],
                    data: {
                        labels: rangos.map(function (r) { return r.etiqueta; }),
                        datasets: [
                            { label: 'Pendiente de revisión',      data: rangos.map(function (r) { return r.cant_pendientes; }), backgroundColor: '#ffc107' },
                            { label: 'Revisado sin observaciones', data: rangos.map(function (r) { return r.cant_revisadas; }),  backgroundColor: '#007bff' },
                            { label: 'Devuelto antecedentes',      data: rangos.map(function (r) { return r.cant_devueltas; }),  backgroundColor: '#dc3545' }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 26 } },
                        plugins: {
                            legend: { position: 'bottom', labels: { font: { size: 12, weight: 'bold' } } },
                            barDataLabelsPlugin: { enabled: true, clp: false, stacked: false, fontSize: 13 },
                            tooltip: {
                                callbacks: {
                                    afterBody: function (items) {
                                        var idx = items[0].dataIndex;
                                        return 'Monto acumulado rango: ' + clp(rangos[idx].monto_total);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { ticks: { font: { size: 12, weight: '600' } } },
                            y: { beginAtZero: true, ticks: { precision: 0, font: { size: 12 } } }
                        }
                    }
                });

                var tbody = '';
                rangos.forEach(function (r) {
                    tbody += '<tr>' +
                        '<td class="font-weight-bold text-left">' + esc(r.etiqueta) + '</td>' +
                        '<td><span class="badge badge-warning text-dark">' + r.cant_pendientes + '</span></td>' +
                        '<td><span class="badge badge-primary">' + r.cant_revisadas + '</span></td>' +
                        '<td><span class="badge badge-danger">' + r.cant_devueltas + '</span></td>' +
                        '<td class="font-weight-bold">' + r.cant_total + '</td>' +
                        '<td class="text-right font-weight-bold">' + clp(r.monto_total) + '</td>' +
                    '</tr>';
                });
                document.getElementById('tbodyAntiguedadResumen').innerHTML = tbody;
            }

            function renderizarGestion(g) {
                document.getElementById('gestPctPagadas').textContent        = g.porcentaje_pagadas + '%';
                document.getElementById('gestPctDevolucion').textContent     = g.porcentaje_devolucion + '%';
                document.getElementById('gestMontoPendiente').textContent    = clp(g.monto_pendiente);
                document.getElementById('gestTiempoPago').textContent        = g.tiempo_promedio_pago !== null ? (g.tiempo_promedio_pago + ' días') : 'S/D';
                document.getElementById('gestTiempoPagoDetalle').textContent = g.pago_incluidos + ' incl. / ' + g.pago_excluidos + ' excl. sin fecha';
                document.getElementById('gestTiempoRevision').textContent    = g.tiempo_promedio_revision !== null ? (g.tiempo_promedio_revision + ' días') : 'S/D';
                document.getElementById('gestTiempoRevisionDetalle').textContent = g.revision_incluidos + ' incl. / ' + g.revision_excluidos + ' excl. sin fecha';
                document.getElementById('gestEventosDevolucion').textContent = g.eventos_historicos_devol;
                document.getElementById('gestDevolActualDetalle').textContent = g.facturas_devueltas_actuales + ' devuelta(s) actualmente';
            }

            function renderizarRankingTabla() {
                var datos = rankingActual.slice().sort(function (a, b) {
                    var va = a[ordenRanking.col];
                    var vb = b[ordenRanking.col];
                    if (typeof va === 'string') {
                        return ordenRanking.dir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
                    }
                    return ordenRanking.dir === 'asc' ? (va - vb) : (vb - va);
                });

                var html = '';
                if (!datos.length) {
                    html = '<tr><td colspan="10" class="text-center text-muted py-3">Sin registros para los filtros seleccionados.</td></tr>';
                } else {
                    datos.forEach(function (d) {
                        var pctCls = d.porcentaje_pago >= 80 ? 'badge-success' : (d.porcentaje_pago >= 40 ? 'badge-warning text-dark' : 'badge-danger');
                        html += '<tr>' +
                            '<td class="font-weight-bold">' + esc(d.departamento) + '</td>' +
                            '<td class="text-center">' + d.cant_oficios + '</td>' +
                            '<td class="text-center font-weight-bold">' + d.cant_facturas + '</td>' +
                            '<td class="text-right font-weight-bold">' + clp(d.monto_facturado) + '</td>' +
                            '<td class="text-center"><span class="badge badge-success" style="font-size: 13px;">' + d.facturas_pagadas + '</span></td>' +
                            '<td class="text-right text-success font-weight-bold">' + clp(d.monto_pagado) + '</td>' +
                            '<td class="text-center"><span class="badge badge-warning text-dark" style="font-size: 13px;">' + d.facturas_pendientes + '</span></td>' +
                            '<td class="text-right font-weight-bold" style="color:#d96506;">' + clp(d.monto_pendiente) + '</td>' +
                            '<td class="text-center"><span class="badge badge-danger" style="font-size: 13px;">' + d.facturas_devueltas + '</span></td>' +
                            '<td class="text-center"><span class="badge ' + pctCls + '" style="font-size: 13px;">' + d.porcentaje_pago + '%</span></td>' +
                        '</tr>';
                    });
                }
                document.getElementById('tbodyRankingDeptos').innerHTML = html;
            }

            function renderizarAnalisisPermanencia(t) {
                if (!t) return;
                var k = t.kpis || {};
                var distPag = t.distribucion_rangos || [];
                var pendAnt = t.pendientes_antiguedad || [];

                // Panel A: Pagadas
                document.getElementById('anaPromPagadas').textContent = k.promedio_pagadas !== null ? (k.promedio_pagadas + ' d') : 'S/D';
                document.getElementById('anaMinPagadas').textContent  = k.menor_tiempo !== null ? (k.menor_tiempo + ' d') : 'S/D';
                document.getElementById('anaMaxPagadas').textContent  = k.mayor_tiempo !== null ? (k.mayor_tiempo + ' d') : 'S/D';
                document.getElementById('anaCantPagadas').textContent = k.incluidos_pagadas || 0;
                document.getElementById('anaExcluidosPagadas').textContent = (k.excluidos_pagadas || 0) > 0
                    ? ('Excluidos del cálculo por fechas faltantes/inválidas: ' + k.excluidos_pagadas)
                    : 'Todos los registros pagados cuentan con fechas válidas.';

                // Panel B: Pendientes
                document.getElementById('anaPromPendientes').textContent  = k.promedio_pendientes !== null ? (k.promedio_pendientes + ' d') : 'S/D';
                document.getElementById('anaMaxPendientes').textContent   = k.max_dias_pendientes !== null ? (k.max_dias_pendientes + ' d') : 'S/D';
                document.getElementById('anaCantPendientes').textContent  = k.incluidos_pendientes || 0;
                document.getElementById('anaMontoPendientes').textContent = clp(k.monto_total_pendientes || 0);
                document.getElementById('anaExcluidosPendientes').textContent = (k.excluidos_pendientes || 0) > 0
                    ? ('Excluidos del cálculo por fecha de emisión de factura faltante: ' + k.excluidos_pendientes)
                    : 'Todas las facturas pendientes cuentan con fecha de emisión válida.';

                // Rangos con colores Verde / Azul / Amarillo / Naranjo / Rojo
                var htmlRangos = '';
                pendAnt.forEach(function (r) {
                    var txtColor = (r.color === '#ffc107') ? '#212529' : '#ffffff';
                    htmlRangos += '<tr>' +
                        '<td><span class="badge px-2 py-1" style="background:' + r.color + '; color:' + txtColor + ';">' + esc(r.etiqueta) + '</span></td>' +
                        '<td class="text-center font-weight-bold">' + r.cantidad + '</td>' +
                        '<td class="text-center">' + (r.cant_devueltas > 0 ? '<span class="badge badge-danger">' + r.cant_devueltas + ' dev.</span>' : '<span class="text-muted">0</span>') + '</td>' +
                        '<td class="text-right font-weight-bold">' + clp(r.monto_total) + '</td>' +
                    '</tr>';
                });
                document.getElementById('tbodyAnaRangosPendientes').innerHTML = htmlRangos;

                // Gráfico Comparativo: Pagadas vs Pendientes
                destruirChart('compTiempos');
                charts.compTiempos = new Chart(document.getElementById('chartComparativoTiempos').getContext('2d'), {
                    type: 'bar',
                    plugins: [barDataLabelsPlugin],
                    data: {
                        labels: pendAnt.map(function (r) { return r.etiqueta; }),
                        datasets: [
                            {
                                label: 'Facturas pagadas (tiempo cerrado hasta pago)',
                                data: distPag.map(function (r) { return r.cantidad; }),
                                backgroundColor: '#28a745'
                            },
                            {
                                label: 'Facturas pendientes (tiempo en curso hasta hoy)',
                                data: pendAnt.map(function (r) { return r.cantidad; }),
                                backgroundColor: '#fd7e14'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 26 } },
                        plugins: {
                            legend: { position: 'bottom', labels: { font: { size: 12, weight: 'bold' } } },
                            barDataLabelsPlugin: { enabled: true, clp: false, fontSize: 12 }
                        },
                        scales: {
                            x: { ticks: { font: { size: 12, weight: '600' } } },
                            y: { beginAtZero: true, ticks: { precision: 0, font: { size: 12 } } }
                        }
                    }
                });

                // Tabla 7: Facturas que requieren atención y seguimiento (solo no pagadas, ordenadas de mayor a menor días pendientes según fecha de factura)
                var pendientesLista = (t.detalle_facturas || []).filter(function (f) { return !f.es_pagada; });
                pendientesLista.sort(function (a, b) { return (b.dias_desde_factura ?? -1) - (a.dias_desde_factura ?? -1); });

                var htmlAtencion = '';
                if (!pendientesLista.length) {
                    htmlAtencion = '<tr><td colspan="11" class="text-center text-muted py-3">No existen facturas pendientes de pago para los filtros seleccionados.</td></tr>';
                } else {
                    pendientesLista.forEach(function (f) {
                        var diasF = f.dias_desde_factura;
                        var bg = '';
                        if (diasF !== null && diasF !== undefined) {
                            if (diasF > 30) bg = 'style="background-color: #f8d7da;"';
                            else if (diasF > 20) bg = 'style="background-color: #ffe5cc;"';
                            else if (diasF > 10) bg = 'style="background-color: #fff9db;"';
                        }
                        var badgeCls = f.es_devuelta ? 'badge-danger' : (f.estado_codigo === 'REVISADO SIN OBSERVACIONES' ? 'badge-primary' : 'badge-warning text-dark');
                        var anuladaBadge = f.factura_anulada ? '<span class="badge badge-danger">SI</span>' : '<span class="badge badge-secondary">NO</span>';
                        htmlAtencion += '<tr ' + bg + '>' +
                            '<td>' + esc(f.departamento) + '</td>' +
                            '<td class="text-center font-weight-bold">' + esc(f.numero_oficio) + '</td>' +
                            '<td class="text-center text-primary">' + esc(f.numero_orden) + '</td>' +
                            '<td class="text-center font-weight-bold">' + esc(f.numero_factura) + '</td>' +
                            '<td>' + esc(f.razon_social) + '</td>' +
                            '<td class="text-center" style="white-space:nowrap;">' + esc(f.fecha_factura || '-') + '</td>' +
                            '<td class="text-center" style="white-space:nowrap;">' + esc(f.fecha_recepcion || '-') + '</td>' +
                            '<td class="text-center font-weight-bold">' + (diasF !== null && diasF !== undefined ? (diasF + ' días') : 'S/D') + '</td>' +
                            '<td class="text-center">' + anuladaBadge + '</td>' +
                            '<td class="text-center"><span class="badge ' + badgeCls + '">' + esc(f.estado_label) + '</span></td>' +
                            '<td class="text-right font-weight-bold" style="white-space:nowrap;">' + clp(f.monto_factura) + '</td>' +
                        '</tr>';
                    });
                }
                document.getElementById('tbodyFacturasAtencion').innerHTML = htmlAtencion;
            }

            function renderizarTiemposTramitacion(t, anioEv) {
                if (!t) return;
                document.getElementById('badgeAnioTiempos').textContent = anioEv || selAnioEvol.value;

                // Gráfico 6: Cantidad según días de tramitación (pagadas)
                destruirChart('distTiempos');
                var rangos = t.distribucion_rangos || [];
                charts.distTiempos = new Chart(document.getElementById('chartDistribucionTiempos').getContext('2d'), {
                    type: 'bar',
                    plugins: [barDataLabelsPlugin],
                    data: {
                        labels: rangos.map(function (r) { return r.etiqueta; }),
                        datasets: [{
                            label: 'Facturas Pagadas',
                            data: rangos.map(function (r) { return r.cantidad; }),
                            backgroundColor: rangos.map(function (r) { return r.color; })
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 26 } },
                        plugins: {
                            legend: { display: false },
                            barDataLabelsPlugin: { enabled: true, clp: false, mostrarCeros: true, fontSize: 12 },
                            tooltip: {
                                callbacks: {
                                    label: function (c) {
                                        var item = rangos[c.dataIndex];
                                        return ' ' + item.cantidad + ' factura(s) (' + item.porcentaje + '%)';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { ticks: { font: { size: 12, weight: '600' } } },
                            y: { beginAtZero: true, ticks: { precision: 0, font: { size: 12 } } }
                        }
                    }
                });

                // Gráfico 7: Promedio de días de pago por departamento
                destruirChart('deptosTiempos');
                var porDepto = t.por_departamento || [];
                charts.deptosTiempos = new Chart(document.getElementById('chartTiemposDepartamento').getContext('2d'), {
                    type: 'bar',
                    plugins: [barDataLabelsPlugin],
                    data: {
                        labels: porDepto.map(function (d) { return d.departamento; }),
                        datasets: [
                            { label: 'Promedio (días)', data: porDepto.map(function (d) { return d.promedio_dias; }), backgroundColor: '#1a3b6e' },
                            { label: 'Mayor tiempo (días)', data: porDepto.map(function (d) { return d.max_dias; }), backgroundColor: '#fd7e14' }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 26 } },
                        plugins: {
                            legend: { position: 'bottom', labels: { font: { size: 12, weight: 'bold' } } },
                            barDataLabelsPlugin: { enabled: true, clp: false, fontSize: 12 },
                            tooltip: {
                                callbacks: {
                                    afterBody: function (items) {
                                        var d = porDepto[items[0].dataIndex];
                                        return 'Facturas pagadas consideradas: ' + d.cant_pagadas;
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { ticks: { font: { size: 11, weight: '600' } } },
                            y: { beginAtZero: true, ticks: { font: { size: 12 } } }
                        }
                    }
                });

                // Gráfico 8: Evolución mensual del tiempo promedio de pago
                destruirChart('evolTiempos');
                var evT = t.evolucion_mensual || [];
                charts.evolTiempos = new Chart(document.getElementById('chartEvolucionTiempos').getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: evT.map(function (x) { return x.etiqueta; }),
                        datasets: [{
                            label: 'Promedio días de pago',
                            data: evT.map(function (x) { return x.promedio_dias; }),
                            borderColor: '#17a2b8',
                            backgroundColor: 'rgba(23,162,184,0.12)',
                            fill: true,
                            spanGaps: true,
                            tension: 0.3,
                            pointRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: function (c) {
                                        var item = evT[c.dataIndex];
                                        return item.promedio_dias !== null
                                            ? (' Promedio: ' + item.promedio_dias + ' días (' + item.cantidad + ' pagadas)')
                                            : ' Sin pagos en el mes';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { font: { size: 12 } } }
                        }
                    }
                });

                // Apartado 9: Control de pendientes por antigüedad
                var pendAnt = t.pendientes_antiguedad || [];
                var htmlPend = '';
                pendAnt.forEach(function (p) {
                    htmlPend += '<tr>' +
                        '<td class="font-weight-bold"><span class="badge mr-1" style="background:' + p.color + ';">&nbsp;</span>' + esc(p.etiqueta) + '</td>' +
                        '<td class="text-center font-weight-bold">' + p.cantidad + '</td>' +
                        '<td class="text-center"><span class="badge badge-warning text-dark">' + p.cant_en_tramite + '</span></td>' +
                        '<td class="text-center"><span class="badge badge-danger">' + p.cant_devueltas + '</span></td>' +
                        '<td class="text-right font-weight-bold">' + clp(p.monto_total) + '</td>' +
                        '<td class="small">' + esc(p.departamentos_texto) + '</td>' +
                    '</tr>';
                });
                document.getElementById('tbodyPendientesTiempos').innerHTML = htmlPend;

                // Tabla 10: Detalle por factura
                detalleTiemposActual = t.detalle_facturas || [];
                renderizarTablaDetalleTiempos();
            }

            function renderizarTablaDetalleTiempos() {
                var fDepto = (document.getElementById('fltDetDepto').value || '').trim().toUpperCase();
                var fOfic  = (document.getElementById('fltDetOficio').value || '').trim().toUpperCase();
                var fFact  = (document.getElementById('fltDetFactura').value || '').trim().toUpperCase();
                var fEst   = document.getElementById('fltDetEstado').value || '';

                var lista = detalleTiemposActual.filter(function (item) {
                    if (fDepto && item.departamento.toUpperCase().indexOf(fDepto) === -1) return false;
                    if (fOfic  && item.numero_oficio.toUpperCase().indexOf(fOfic) === -1) return false;
                    if (fFact  && item.numero_factura.toUpperCase().indexOf(fFact) === -1) return false;
                    if (fEst   && item.estado_codigo !== fEst) return false;
                    return true;
                });

                if (!ordenDetalleTiempos.inicial) {
                    var col = ordenDetalleTiempos.col;
                    var dir = ordenDetalleTiempos.dir;
                    lista.sort(function (a, b) {
                        var va = a[col], vb = b[col];
                        if (col === 'dias' || col === 'dias_factura_total') {
                            va = (va === null || va === undefined) ? -1 : Number(va);
                            vb = (vb === null || vb === undefined) ? -1 : Number(vb);
                            return dir === 'asc' ? (va - vb) : (vb - va);
                        }
                        return dir === 'asc'
                            ? String(va || '').localeCompare(String(vb || ''))
                            : String(vb || '').localeCompare(String(va || ''));
                    });
                } else {
                    lista.sort(function (a, b) {
                        if (a.es_pagada !== b.es_pagada) return a.es_pagada ? 1 : -1;
                        return (b.dias_factura_total ?? -1) - (a.dias_factura_total ?? -1);
                    });
                }

                var html = '';
                if (!lista.length) {
                    html = '<tr><td colspan="12" class="text-center text-muted py-3">No hay facturas que coincidan con los filtros seleccionados.</td></tr>';
                } else {
                    lista.forEach(function (f) {
                        var diasMostrar = f.dias_factura_total;
                        var rowStyle = '';
                        if (!f.es_pagada && diasMostrar !== null && diasMostrar !== undefined) {
                            if (diasMostrar > 30) rowStyle = 'style="background-color: #f8d7da;"';
                            else if (diasMostrar > 20) rowStyle = 'style="background-color: #fff3cd;"';
                        }
                        var badgeCls = f.es_pagada ? 'badge-success' : (f.es_devuelta ? 'badge-danger' : (f.estado_codigo === 'REVISADO SIN OBSERVACIONES' ? 'badge-primary' : 'badge-warning text-dark'));
                        var diasTxt = (diasMostrar !== null && diasMostrar !== undefined) ? ('<strong>' + diasMostrar + ' días</strong>') : '<span class="text-muted">S/D</span>';
                        var anuladaBadge = f.factura_anulada ? '<span class="badge badge-danger">SI</span>' : '<span class="badge badge-secondary">NO</span>';
                        html += '<tr ' + rowStyle + '>' +
                            '<td>' + esc(f.departamento) + '</td>' +
                            '<td class="text-center font-weight-bold">' + esc(f.numero_oficio) + '</td>' +
                            '<td class="text-center text-primary">' + esc(f.numero_orden) + '</td>' +
                            '<td class="text-center font-weight-bold">' + esc(f.numero_factura) + '</td>' +
                            '<td class="text-center">' + esc(f.rut_proveedor) + '</td>' +
                            '<td>' + esc(f.razon_social) + '</td>' +
                            '<td class="text-center" style="white-space:nowrap;">' + esc(f.fecha_factura || '-') + '</td>' +
                            '<td class="text-center" style="white-space:nowrap;">' + esc(f.fecha_recepcion) + '</td>' +
                            '<td class="text-center" style="white-space:nowrap;">' + (f.fecha_pago ? esc(f.fecha_pago) : '<span class="text-muted">—</span>') + '</td>' +
                            '<td class="text-center">' + diasTxt + '</td>' +
                            '<td class="text-center">' + anuladaBadge + '</td>' +
                            '<td class="text-center"><span class="badge ' + badgeCls + '">' + esc(f.estado_label) + '</span></td>' +
                        '</tr>';
                    });
                }
                document.getElementById('tbodyDetalleTiempos').innerHTML = html;
            }

            function renderizarTodo(datos) {
                if (!datos) return;
                renderizarKPIs(datos.kpis);
                renderizarAnalisisPermanencia(datos.tiempos_tramitacion);
                renderizarTiemposTramitacion(datos.tiempos_tramitacion, datos.anio_evolucion);
                renderizarEstados(datos.distribucion_estados);
                renderizarDeptos(datos.departamentos);
                renderizarEvolucion(datos.evolucion_mensual);
                renderizarFactoring(datos.factoring);
                renderizarAntiguedad(datos.antiguedad);
                renderizarGestion(datos.gestion);
                rankingActual = datos.departamentos || [];
                renderizarRankingTabla();
            }

            function construirQueryParams() {
                var params = new URLSearchParams(new FormData(formFiltros));
                params.set('anio_evolucion', selAnioEvol.value);
                return params.toString();
            }

            function actualizarDashboardAjax() {
                container.classList.add('dashboard-loading');
                var qs = construirQueryParams();
                fetch(urlDatosDash + '?' + qs, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        container.classList.remove('dashboard-loading');
                        if (res && res.ok && res.datos) {
                            renderizarTodo(res.datos);
                        }
                    })
                    .catch(function () {
                        container.classList.remove('dashboard-loading');
                    });
            }

            formFiltros.addEventListener('submit', function (e) {
                e.preventDefault();
                actualizarDashboardAjax();
            });

            selAnioEvol.addEventListener('change', actualizarDashboardAjax);

            document.getElementById('btnLimpiarDash').addEventListener('click', function () {
                formFiltros.reset();
                document.getElementById('fltFechaDesde').value = '';
                document.getElementById('fltFechaHasta').value = '';
                document.getElementById('fltRutProveedor').value = '';
                actualizarDashboardAjax();
            });

            document.getElementById('btnExportarDash').addEventListener('click', function () {
                var params = new URLSearchParams();
                var dep = document.getElementById('fltDepartamento').value;
                var est = document.getElementById('fltEstado').value;
                var tip = document.getElementById('fltTipoDoc').value;
                if (dep) params.set('departamento_id', dep);
                if (est) params.set('estado_finanzas', est);
                if (tip) params.set('tipo_documento_id', tip);
                var qs = params.toString();
                this.href = qs ? (urlExportar + '?' + qs) : urlExportar;
            });

            document.querySelectorAll('#tablaRankingDeptos thead th[data-col]').forEach(function (th) {
                th.addEventListener('click', function () {
                    var col = this.getAttribute('data-col');
                    if (ordenRanking.col === col) {
                        ordenRanking.dir = (ordenRanking.dir === 'desc') ? 'asc' : 'desc';
                    } else {
                        ordenRanking.col = col;
                        ordenRanking.dir = (col === 'departamento') ? 'asc' : 'desc';
                    }
                    renderizarRankingTabla();
                });
            });

            ['fltDetDepto', 'fltDetOficio', 'fltDetFactura', 'fltDetEstado'].forEach(function (idEl) {
                var el = document.getElementById(idEl);
                if (el) {
                    el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', renderizarTablaDetalleTiempos);
                }
            });

            document.querySelectorAll('#tablaDetalleTiempos thead th[data-col]').forEach(function (th) {
                th.addEventListener('click', function () {
                    var col = this.getAttribute('data-col');
                    ordenDetalleTiempos.inicial = false;
                    if (ordenDetalleTiempos.col === col) {
                        ordenDetalleTiempos.dir = (ordenDetalleTiempos.dir === 'desc') ? 'asc' : 'desc';
                    } else {
                        ordenDetalleTiempos.col = col;
                        ordenDetalleTiempos.dir = (col === 'dias') ? 'desc' : 'asc';
                    }
                    renderizarTablaDetalleTiempos();
                });
            });

            renderizarTodo(datosIniciales);
        });
    </script>
@endpush
