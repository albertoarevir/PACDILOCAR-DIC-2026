@extends('layouts.admin')

@section('content')
    @php
        $user = auth()->user();
        $estadosPermitidos = \App\Http\Controllers\PagoFacturaController::estadosPermitidosParaUsuario($user);
        $puedeEditarFechaDevolucion = $user && ($user->can('EDITAR FECHA DEVOLUCION FACTURA') || $user->hasAnyRole(['ADMINISTRADOR', 'JEFE FINANZAS']));
        $puedeRegistrarPago = in_array(\App\Models\PagoFactura::ESTADO_PAGADO, $estadosPermitidos, true);
    @endphp

    <div class="container-fluid px-4 pt-2">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 style="font-size: 28px; color: rgb(57, 103, 156); margin-bottom: 0;">
                <strong><i class="bi bi-receipt-cutoff mr-2"></i>Módulo de Facturas a Pago – Departamento de Finanzas (L.8)</strong>
            </h2>
        </div>

        {{-- SÉPTIMA ETAPA: INDICADORES SUPERIORES (2 FILAS DE 4 TARJETAS) --}}
        <div class="row mb-2">
            <div class="col-lg-3 col-md-6 col-sm-6 mb-2">
                <div class="small-box bg-info shadow-sm h-100 mb-0" style="overflow: hidden; position: relative;">
                    <div class="inner">
                        <div class="d-flex align-items-baseline justify-content-between pr-4 mb-1">
                            <h3 id="kpiTotalRecibidas" class="mb-0">{{ $indicadores['total_recibidas'] ?? 0 }}</h3>
                            <span id="kpiMontoTotalRecibidas" class="font-weight-bold" style="font-size: 20px;">{{ $indicadores['monto_total_recibidas'] ?? '$ 0' }}</span>
                        </div>
                        <p class="mb-0 font-weight-bold">Total Facturas Recibidas</p>
                    </div>
                    <div class="icon">
                        <i class="bi bi-files" style="font-size: 42px !important; top: 18px !important; right: 12px !important;"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 col-sm-6 mb-2">
                <div class="small-box bg-warning shadow-sm h-100 mb-0" style="overflow: hidden; position: relative;">
                    <div class="inner">
                        <div class="d-flex align-items-baseline justify-content-between pr-4 mb-1">
                            <h3 id="kpiPendientes" class="text-dark mb-0">{{ $indicadores['pendientes'] ?? 0 }}</h3>
                            <span id="kpiMontoPendientes" class="font-weight-bold text-dark" style="font-size: 20px;">{{ $indicadores['monto_pendientes'] ?? '$ 0' }}</span>
                        </div>
                        <p class="mb-0 font-weight-bold text-dark">Pendientes de Revisión</p>
                    </div>
                    <div class="icon">
                        <i class="bi bi-hourglass-split" style="font-size: 42px !important; top: 18px !important; right: 12px !important;"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 col-sm-6 mb-2">
                <div class="small-box bg-primary shadow-sm h-100 mb-0" style="overflow: hidden; position: relative;">
                    <div class="inner">
                        <div class="d-flex align-items-baseline justify-content-between pr-4 mb-1">
                            <h3 id="kpiRevisadas" class="mb-0">{{ $indicadores['revisadas'] ?? 0 }}</h3>
                            <span id="kpiMontoRevisadas" class="font-weight-bold" style="font-size: 20px;">{{ $indicadores['monto_revisadas'] ?? '$ 0' }}</span>
                        </div>
                        <p class="mb-0 font-weight-bold">Revisado sin Observaciones</p>
                    </div>
                    <div class="icon">
                        <i class="bi bi-clipboard2-check" style="font-size: 42px !important; top: 18px !important; right: 12px !important;"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 col-sm-6 mb-2">
                <div class="small-box bg-danger shadow-sm h-100 mb-0" style="overflow: hidden; position: relative;">
                    <div class="inner">
                        <div class="d-flex align-items-baseline justify-content-between pr-4 mb-1">
                            <h3 id="kpiDevueltas" class="mb-0">{{ $indicadores['devueltas'] ?? 0 }}</h3>
                            <span id="kpiMontoDevueltas" class="font-weight-bold" style="font-size: 20px;">{{ $indicadores['monto_devueltas'] ?? '$ 0' }}</span>
                        </div>
                        <p class="mb-0 font-weight-bold">Facturas Devueltas</p>
                    </div>
                    <div class="icon">
                        <i class="bi bi-arrow-return-left" style="font-size: 42px !important; top: 18px !important; right: 12px !important;"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-lg-3 col-md-6 col-sm-6 mb-2">
                <div class="small-box bg-success shadow-sm h-100 mb-0" style="overflow: hidden; position: relative;">
                    <div class="inner">
                        <div class="d-flex align-items-baseline justify-content-between pr-4 mb-1">
                            <h3 id="kpiPagadas" class="mb-0">{{ $indicadores['pagadas'] ?? 0 }}</h3>
                            <span id="kpiMontoPagadas" class="font-weight-bold" style="font-size: 20px;">{{ $indicadores['monto_pagadas'] ?? '$ 0' }}</span>
                        </div>
                        <p class="mb-0 font-weight-bold">Facturas Pagadas</p>
                    </div>
                    <div class="icon">
                        <i class="bi bi-check2-circle" style="font-size: 42px !important; top: 18px !important; right: 12px !important;"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 col-sm-6 mb-2">
                <div class="small-box bg-danger shadow-sm h-100 mb-0" style="overflow: hidden; position: relative;">
                    <div class="inner">
                        <div class="d-flex align-items-baseline justify-content-between pr-4 mb-1">
                            <h3 id="kpiDevueltasRiesgos" class="mb-0">{{ $indicadores['devueltas_riesgos'] ?? 0 }}</h3>
                            <span id="kpiMontoDevueltasRiesgos" class="font-weight-bold" style="font-size: 20px;">{{ $indicadores['monto_devueltas_riesgos'] ?? '$ 0' }}</span>
                        </div>
                        <p class="mb-0 font-weight-bold">Devolver Of. de Riesgos</p>
                    </div>
                    <div class="icon">
                        <i class="bi bi-exclamation-octagon" style="font-size: 42px !important; top: 18px !important; right: 12px !important;"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 col-sm-6 mb-2">
                <div class="small-box bg-dark shadow-sm h-100 mb-0" style="overflow: hidden; position: relative;">
                    <div class="inner">
                        <div class="d-flex align-items-baseline justify-content-between pr-4 mb-1">
                            <h3 id="kpiRechazadas" class="mb-0">{{ $indicadores['rechazadas'] ?? 0 }}</h3>
                            <span id="kpiMontoRechazadas" class="font-weight-bold" style="font-size: 20px;">{{ $indicadores['monto_rechazadas'] ?? '$ 0' }}</span>
                        </div>
                        <p class="mb-0 font-weight-bold">Pago Rechazado</p>
                    </div>
                    <div class="icon">
                        <i class="bi bi-x-octagon" style="font-size: 42px !important; top: 18px !important; right: 12px !important;"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 col-sm-6 mb-2">
                <div class="small-box bg-info shadow-sm h-100 mb-0" style="overflow: hidden; position: relative;">
                    <div class="inner">
                        <div class="d-flex align-items-baseline justify-content-between pr-4 mb-1">
                            <h3 id="kpiRevisadasObs" class="mb-0">{{ $indicadores['revisadas_obs'] ?? 0 }}</h3>
                            <span id="kpiMontoRevisadasObs" class="font-weight-bold" style="font-size: 20px;">{{ $indicadores['monto_revisadas_obs'] ?? '$ 0' }}</span>
                        </div>
                        <p class="mb-0 font-weight-bold">Revisado con Observaciones</p>
                    </div>
                    <div class="icon">
                        <i class="bi bi-journal-check" style="font-size: 42px !important; top: 18px !important; right: 12px !important;"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- TERCERA ETAPA: FILTROS DE BÚSQUEDA --}}
        <div class="card card-outline card-info mb-3 shadow-sm">
            <div class="card-header py-2">
                <h3 class="card-title font-weight-bold" style="font-size: 15px;">
                    <i class="bi bi-funnel-fill mr-1 text-info"></i> Filtros de Búsqueda de Oficios y Facturas
                </h3>
            </div>
            <div class="card-body py-3">
                <form method="GET" action="{{ route('pago_factura.index') }}" id="formFiltrosFacturas">
                    @php
                        $mesesFiltro = [
                            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
                        ];
                    @endphp
                    <div class="row align-items-end">
                        <div class="col-lg col-md-3 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Año</label>
                            <select name="anio" class="form-control form-control-sm">
                                <option value="">-- Todos --</option>
                                @foreach ($aniosDisponibles as $anioItem)
                                    <option value="{{ $anioItem }}" {{ (string) request('anio') === (string) $anioItem ? 'selected' : '' }}>
                                        {{ $anioItem }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg col-md-3 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Mes</label>
                            <select name="mes" class="form-control form-control-sm">
                                <option value="">-- Todos --</option>
                                @foreach ($mesesFiltro as $numMes => $nombreMes)
                                    <option value="{{ $numMes }}" {{ (string) request('mes') === (string) $numMes ? 'selected' : '' }}>
                                        {{ $nombreMes }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg col-md-3 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Departamento Remitente</label>
                            <select name="departamento_id" class="form-control form-control-sm">
                                <option value="">-- Todos los Departamentos --</option>
                                @foreach ($departamentos as $dep)
                                    <option value="{{ $dep->id }}" {{ (string) request('departamento_id') === (string) $dep->id ? 'selected' : '' }}>
                                        {{ $dep->detalle }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg col-md-3 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">ID Orden de Compra</label>
                            <input type="text" name="orden_compra" class="form-control form-control-sm"
                                placeholder="Ej: 3439-91-AG26" value="{{ request('orden_compra') }}">
                        </div>

                        <div class="col-lg col-md-3 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Número de Oficio</label>
                            <input type="text" name="numero_oficio" class="form-control form-control-sm"
                                placeholder="Ej: 100" value="{{ request('numero_oficio') }}">
                        </div>

                        <div class="col-lg col-md-3 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Número de Factura</label>
                            <input type="text" name="numero_factura" class="form-control form-control-sm"
                                placeholder="Ej: 1234" value="{{ request('numero_factura') }}">
                        </div>

                        <div class="col-lg col-md-3 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Tipo de Documento</label>
                            <select name="tipo_documento_id" class="form-control form-control-sm">
                                <option value="">-- Todos --</option>
                                @foreach ($tiposDocumento as $idTipo => $nombreTipo)
                                    <option value="{{ $idTipo }}" {{ (string) request('tipo_documento_id') === (string) $idTipo ? 'selected' : '' }}>
                                        {{ $nombreTipo }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg col-md-3 col-sm-6 mb-2">
                            <label class="small font-weight-bold mb-1">Estado de las Facturas</label>
                            <select name="estado_finanzas" class="form-control form-control-sm">
                                <option value="">-- Todos los Estados --</option>
                                @foreach ($estadosFiltro as $claveEstado => $etiquetaEstado)
                                    <option value="{{ $claveEstado }}" {{ request('estado_finanzas') === $claveEstado ? 'selected' : '' }}>
                                        {{ $etiquetaEstado }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mt-2">
                        <div class="col-12 text-right">
                            <button type="submit" class="btn btn-info btn-sm mr-1">
                                <i class="bi bi-search"></i> Filtrar
                            </button>
                            <a href="{{ route('pago_factura.exportar_excel', request()->query()) }}"
                               id="btnExportarExcel"
                               class="btn btn-success btn-sm mr-1">
                                <i class="bi bi-file-earmark-excel-fill mr-1"></i> EXPORTAR A EXCEL
                            </a>
                            <a href="{{ route('pago_factura.index') }}" class="btn btn-secondary btn-sm">
                                <i class="bi bi-arrow-counterclockwise"></i> Limpiar Filtros
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- TERCERA ETAPA: LISTADO GENERAL CONSOLIDADO POR OFICIO --}}
        <div class="card card-outline card-info shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold">
                    <i class="bi bi-table mr-1"></i> Listado General de Oficios Remitidos a Finanzas (Consolidado)
                </h3>
                <div class="card-tools">
                    <span class="badge badge-info p-2">
                        <span style="font-size: 13px;">Mostrando {{ $oficiosConsolidados->count() }} de {{ $oficiosConsolidados->total() }} oficio(s) (Máx. 10 por página)</span>
                    </span>
                </div>
            </div>

            <div class="card-body p-2" style="font-size: 13px;">
                <style>
                    tr.fila-pendientes-revision,
                    tr.fila-pendientes-revision > td {
                        background-color: #ebd775ff !important;
                    }
                    tr.fila-pendientes-revision:hover,
                    tr.fila-pendientes-revision:hover > td {
                        background-color: #fff3bf !important;
                    }
                </style>
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-bordered mb-2" style="width: 100%;">
                        <thead style="background-color: #44afcc; color: #fff; text-align: center;">
                            <tr>
                                <th class="align-middle">1. ID Orden de Compra</th>
                                <th class="align-middle">2. Departamento Remitente</th>
                                <th class="align-middle">3. Número de Oficio</th>
                                <th class="align-middle">4. Fecha del Oficio</th>
                                <th class="align-middle">5. Tipo de Documento</th>
                                <th class="align-middle">6. Última Actualización</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">7. Cant. Total Facturas</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">8. Pendientes Revisión</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">9. Revisado sin observaciones</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">10. Facturas Devueltas</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">11. Revisado con observaciones</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">12. Devolver Of. de Riesgos</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">13. Pago Rechazado</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">14. Facturas Pagadas</th>
                                <th class="align-middle" style="background-color: #263807ff; color: #ffffff;">15. Monto Total Facturas</th>
                                <th class="align-middle" style="min-width: 165px;">16. Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($oficiosConsolidados as $oficio)
                                <tr id="fila-oficio-{{ $oficio->id_oficio }}" class="{{ (int) $oficio->facturas_pendientes !== 0 ? 'fila-pendientes-revision' : '' }}">
                                    <td class="text-center font-weight-bold text-primary">{{ $oficio->ordenes_numeros }}</td>
                                    <td>{{ $oficio->departamento_nombre }}</td>
                                    <td class="text-center font-weight-bold">{{ $oficio->numero_oficio }}</td>
                                    <td class="text-center">{{ \Carbon\Carbon::parse($oficio->fecha_oficio)->format('d-m-Y') }}</td>
                                    <td class="text-center">
                                        {{ \App\Models\PagoFactura::TIPOS_DOCUMENTO[$oficio->tipo_documento_id] ?? 'Otro' }}
                                    </td>
                                    <td class="text-center col-ultima-actualizacion" style="white-space: nowrap;">
                                        {{ $oficio->ultima_actualizacion ? \Carbon\Carbon::parse($oficio->ultima_actualizacion)->format('d-m-Y H:i') : '-' }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-dark col-total-facturas" style="font-size: 16px !important;">{{ $oficio->total_facturas }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-warning text-dark col-facturas-pendientes" style="font-size: 16px !important;">
                                            {{ $oficio->facturas_pendientes }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-primary col-facturas-revisadas" style="font-size: 16px !important;">
                                            {{ $oficio->facturas_revisadas }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-danger col-facturas-devueltas" style="font-size: 16px !important;">
                                            {{ $oficio->facturas_devueltas }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-info col-facturas-revisadas-obs" style="font-size: 16px !important;">
                                            {{ $oficio->facturas_revisadas_obs }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-danger col-facturas-devueltas-riesgos" style="font-size: 16px !important;">
                                            {{ $oficio->facturas_devueltas_riesgos }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-dark col-facturas-rechazadas" style="font-size: 16px !important;">
                                            {{ $oficio->facturas_rechazadas }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-success col-facturas-pagadas" style="font-size: 16px !important;">
                                            {{ $oficio->facturas_pagadas }}
                                        </span>
                                    </td>
                                    <td class="text-right font-weight-bold col-monto-total" style="white-space: nowrap;">
                                        $ {{ number_format((float) $oficio->monto_total_facturas, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                            class="btn btn-primary btn-sm font-weight-bold btn-gestionar-facturas"
                                            data-id-oficio="{{ $oficio->id_oficio }}">
                                            <i class="bi bi-folder2-open mr-1"></i> GESTIONAR FACTURAS
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="16" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox mr-1"></i> No se encontraron oficios con facturas remitidas para los criterios seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Paginación de máximo 10 registros por página --}}
                <div class="d-flex justify-content-between align-items-center mt-3 px-2">
                    <div class="text-muted small">
                        Mostrando registros del {{ $oficiosConsolidados->firstItem() ?? 0 }} al {{ $oficiosConsolidados->lastItem() ?? 0 }} de un total de {{ $oficiosConsolidados->total() }} oficios
                    </div>
                    <div>
                        {{ $oficiosConsolidados->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- =================================================================================
         CUARTA ETAPA: MODAL PRINCIPAL "GESTIÓN DE FACTURAS – DEPARTAMENTO DE FINANZAS"
         ================================================================================= --}}
    <div class="modal fade" id="modalGestionFacturas" tabindex="-1" role="dialog" aria-labelledby="modalGestionFacturasLabel" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog modal-xl" role="document" style="max-width: 94%;">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #1f618d; color: #fff;">
                    <h5 class="modal-title font-weight-bold" id="modalGestionFacturasLabel">
                        <i class="bi bi-clipboard2-check mr-2"></i>GESTIÓN DE FACTURAS – DEPARTAMENTO DE FINANZAS
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    {{-- Cabecera automática del Oficio --}}
                    <div class="card bg-light border mb-3">
                        <div class="card-body py-2 px-3">
                            <div class="row text-sm">
                                <div class="col-md-3">
                                    <span class="text-muted d-block small font-weight-bold">Departamento Remitente:</span>
                                    <strong id="cabDepartamento" class="text-dark" style="font-size: 14px;">-</strong>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted d-block small font-weight-bold">Número de Oficio:</span>
                                    <strong id="cabNumeroOficio" class="text-primary" style="font-size: 15px;">-</strong>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted d-block small font-weight-bold">Fecha de Oficio:</span>
                                    <strong id="cabFechaOficio" class="text-dark" style="font-size: 14px;">-</strong>
                                </div>
                                <div class="col-md-2">
                                    <span class="text-muted d-block small font-weight-bold">Tipo de Documento:</span>
                                    <strong id="cabTipoDocumento" class="text-dark" style="font-size: 14px;">-</strong>
                                </div>
                                <div class="col-md-3 text-right">
                                    <span class="text-muted d-block small font-weight-bold">Cantidad Total de Facturas / Monto:</span>
                                    <div>
                                        <span class="badge badge-dark mr-1" id="cabTotalFacturas" style="font-size: 13px;">0</span>
                                        <strong id="cabMontoTotalOficio" class="text-primary" style="font-size: 15px;">$ 0</strong>
                                    </div>
                                    <div class="mt-1" style="font-size: 13px; line-height: 1.35;">
                                        <div>
                                            <span class="text-muted font-weight-bold">Monto pagado L.8.:</span>
                                            <strong id="cabMontoPagadoL8" class="text-success ml-1">$ 0</strong>
                                        </div>
                                        <div>
                                            <span class="text-muted font-weight-bold">Monto por pagar:</span>
                                            <strong id="cabMontoPorPagarL8" class="text-danger ml-1">$ 0</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Leyenda de Estados --}}
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <span class="small font-weight-bold mr-2">Estados individuales por factura:</span>
                            <span class="badge badge-warning text-dark mr-1">Pendiente de Revisión</span>
                            <span class="badge badge-primary mr-1">Revisado sin observaciones</span>
                            <span class="badge badge-danger mr-1">Devolver antecedentes Depto.</span>
                            <span class="badge badge-danger mr-1">Devolver Of. de Riesgos</span>
                            <span class="badge badge-dark mr-1">Pago Rechazado</span>
                            <span class="badge badge-success">Pagada</span>
                        </div>
                        <div class="small text-muted">
                            <i class="bi bi-info-circle"></i> El cambio de estado se aplica de forma individual sobre cada factura.
                        </div>
                    </div>

                    {{-- Tabla de Facturas asociadas al Oficio --}}
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-striped table-sm mb-0" style="font-size: 13px;">
                            <thead style="background-color: #34495e; color: #fff; text-align: center;">
                                <tr>
                                    <th>1. ID Factura</th>
                                    <th>2. N° Orden de Compra</th>
                                    <th>3. N° Factura</th>
                                    <th>4. RUT Proveedor</th>
                                    <th>5. Razón Social</th>
                                    <th>6. Fecha Factura</th>
                                    <th>7. Monto Factura</th>
                                    <th>Factura Anulada (SI/NO)</th>
                                    <th>8. Estado Actual</th>
                                    <th>9. Fecha Última Gestión</th>
                                    <th style="min-width: 250px;">
                                        10. Acciones
                                        @if ($puedeRegistrarPago)
                                            <div class="small font-weight-normal mt-1" style="font-size: 11px;">
                                                <label class="mb-0" style="cursor: pointer;" title="Seleccionar / deseleccionar todas las facturas elegibles para pago">
                                                    <input type="checkbox" id="chkTodasFacturasPago" class="align-middle mr-1" style="width: 15px; height: 15px; cursor: pointer;">
                                                    Seleccionar todas (<span id="contadorFacturasSeleccionadas">0</span>)
                                                </label>
                                            </div>
                                        @endif
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="tbodyFacturasOficio">
                                <tr>
                                    <td colspan="11" class="text-center py-4 text-muted">Cargando facturas...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    @if ($puedeRegistrarPago)
                        <button type="button" class="btn btn-success font-weight-bold" id="btnPagarFacturasSeleccionadas" disabled>
                            <i class="bi bi-cash-stack mr-1"></i> PAGAR FACTURAS SELECCIONADAS (<span id="contadorBtnPagoMasivo">0</span>)
                        </button>
                    @endif
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="bi bi-x-circle mr-1"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =================================================================================
         ETAPA 5.2: SUB-MODAL "DEVOLVER ANTECEDENTES"
         ================================================================================= --}}
    <div class="modal fade" id="modalDevolverFactura" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content border-danger">
                <div class="modal-header bg-danger text-white" id="devModalHeader">
                    <h5 class="modal-title font-weight-bold">
                        <i class="bi bi-arrow-return-left mr-2"></i><span id="devTituloModal">DEVOLVER ANTECEDENTES DE FACTURA</span>
                    </h5>
                    <button type="button" class="close text-white" id="btnCerrarXDevolver" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="devIdPago">
                    <input type="hidden" id="devTipoDevolucion" value="DEPTO">

                    <div id="alertaErrorDevolver" class="alert alert-danger py-2 px-3 small" style="display: none;"></div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold small">Número de Factura</label>
                            <input type="text" id="devNumeroFactura" class="form-control form-control-sm bg-light" readonly>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold small">RUT Proveedor</label>
                            <input type="text" id="devRutProveedor" class="form-control form-control-sm bg-light" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold small">Razón Social</label>
                        <input type="text" id="devRazonSocial" class="form-control form-control-sm bg-light" readonly>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold small" for="devFechaDevolucion">
                            <span id="devLabelFecha">Fecha de Devolución</span>
                            @if ($puedeEditarFechaDevolucion)
                                <span class="badge badge-info ml-1">Editable por permiso</span>
                            @else
                                <span class="badge badge-secondary ml-1">Automática</span>
                            @endif
                        </label>
                        <input type="date" id="devFechaDevolucion" class="form-control form-control-sm"
                            value="{{ date('Y-m-d') }}" {{ $puedeEditarFechaDevolucion ? '' : 'readonly' }}>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold small" for="devMotivoDevolucion">
                            <span id="devLabelMotivo">Motivo de Devolución</span> <span class="text-danger">*</span>
                        </label>
                        <textarea id="devMotivoDevolucion" rows="4" class="form-control form-control-sm"
                            placeholder="Describa detalladamente el motivo de la devolución para que el departamento de origen pueda subsanar los antecedentes..."></textarea>
                        <small class="form-text text-muted" id="devAyudaMotivo">
                            Esta devolución afectará únicamente a esta factura y será visible para el departamento remitente.
                        </small>
                    </div>

                    <div class="form-group mt-3 mb-0" id="bloqueFacturaAnuladaDev">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="devFacturaAnulada">
                            <label class="custom-control-label font-weight-bold text-danger" for="devFacturaAnulada">
                                Factura Anulada
                            </label>
                        </div>
                        <small class="form-text text-muted">
                            Si marca esta casilla, el monto de esta factura dejará de contabilizarse en "Facturas por Pagar" de la Orden de Compra.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger font-weight-bold" id="btnGuardarDevolucion">
                        <i class="bi bi-send-exclamation mr-1"></i> GUARDAR DEVOLUCIÓN
                    </button>
                    <button type="button" class="btn btn-secondary" id="btnCancelarDevolucion">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =================================================================================
         ETAPA 2: MODAL CONSULTA SOLO LECTURA "Devolución Of. de Tesorería"
         ================================================================================= --}}
    <div class="modal fade" id="modalConsultaDevolucionTesoreria" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content border-danger">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="bi bi-exclamation-octagon mr-2"></i><span id="conTesTituloModal">Devolución Of. de Tesorería</span>
                    </h5>
                    <button type="button" class="close text-white" id="btnCerrarXConsultaTes" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold small">Número de Factura</label>
                            <input type="text" id="conTesNumeroFactura" class="form-control form-control-sm bg-light" readonly>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold small">RUT Proveedor</label>
                            <input type="text" id="conTesRutProveedor" class="form-control form-control-sm bg-light" readonly>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Razón Social</label>
                        <input type="text" id="conTesRazonSocial" class="form-control form-control-sm bg-light" readonly>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold small">Fecha de Devolución</label>
                            <input type="text" id="conTesFechaDevolucion" class="form-control form-control-sm bg-light" readonly>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold small">Usuario que realizó la devolución</label>
                            <input type="text" id="conTesUsuario" class="form-control form-control-sm bg-light" readonly>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Motivo de Devolución</label>
                        <textarea id="conTesMotivo" rows="4" class="form-control form-control-sm bg-light" readonly></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCerrarConsultaTes">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- =================================================================================
         ETAPA 5.3: SUB-MODAL "REGISTRO DE PAGO DE FACTURA"
         ================================================================================= --}}
    <div class="modal fade" id="modalPagarFactura" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content border-success">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="bi bi-cash-coin mr-2"></i><span id="pagTituloModal">REGISTRO DE PAGO DE FACTURA</span>
                    </h5>
                    <button type="button" class="close text-white" id="btnCerrarXPago" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="pagIdPago">

                    <div id="alertaErrorPago" class="alert alert-danger py-2 px-3 small" style="display: none;"></div>

                    {{-- Resumen de facturas seleccionadas (solo modalidad masiva) --}}
                    <div id="pagCardMasivo" class="card border-success mb-3" style="display: none;">
                        <div class="card-body py-2 px-3">
                            <div class="form-row">
                                <div class="form-group col-md-4 mb-2">
                                    <label class="font-weight-bold small mb-1">Número de Oficio</label>
                                    <input type="text" id="pagMasivoOficio" class="form-control form-control-sm font-weight-bold" readonly>
                                </div>
                                <div class="form-group col-md-4 mb-2">
                                    <label class="font-weight-bold small mb-1">Cantidad de Facturas Seleccionadas</label>
                                    <input type="text" id="pagMasivoCantidad" class="form-control form-control-sm font-weight-bold" readonly>
                                </div>
                                <div class="form-group col-md-4 mb-2">
                                    <label class="font-weight-bold small mb-1">Monto Total Acumulado</label>
                                    <input type="text" id="pagMasivoTotal" class="form-control form-control-sm font-weight-bold text-success" readonly>
                                </div>
                            </div>
                            <div class="small text-muted" id="pagMasivoDetalle" style="max-height: 70px; overflow-y: auto;"></div>
                        </div>
                    </div>

                    {{-- Datos de la factura en modo solo lectura --}}
                    <div id="pagCardIndividual" class="card bg-light border mb-3">
                        <div class="card-body py-2 px-3">
                            <div class="form-row">
                                <div class="form-group col-md-3 mb-2">
                                    <label class="font-weight-bold small mb-1">Número de Factura</label>
                                    <input type="text" id="pagNumeroFactura" class="form-control form-control-sm font-weight-bold" readonly>
                                </div>
                                <div class="form-group col-md-3 mb-2">
                                    <label class="font-weight-bold small mb-1">RUT Proveedor</label>
                                    <input type="text" id="pagRutProveedor" class="form-control form-control-sm" readonly>
                                </div>
                                <div class="form-group col-md-3 mb-2">
                                    <label class="font-weight-bold small mb-1">Razón Social</label>
                                    <input type="text" id="pagRazonSocial" class="form-control form-control-sm" readonly>
                                </div>
                                <div class="form-group col-md-3 mb-2">
                                    <label class="font-weight-bold small mb-1">Monto de la Factura</label>
                                    <input type="text" id="pagMontoFactura" class="form-control form-control-sm font-weight-bold text-success" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- A. Fecha de pago de factura y B. Factoring SI / NO --}}
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold small" for="pagFechaPagoFactura">
                                A. Fecha de Pago de Factura <span class="text-danger">*</span>
                            </label>
                            <input type="date" id="pagFechaPagoFactura" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="form-group col-md-6">
                            <label class="font-weight-bold small" for="pagFactoringSelect">
                                B. Factoring <span class="text-danger">*</span>
                            </label>
                            <select id="pagFactoringSelect" class="form-control form-control-sm">
                                <option value="">-- Seleccione SI / NO --</option>
                                <option value="SI">SI</option>
                                <option value="NO">NO</option>
                            </select>
                        </div>
                    </div>

                    {{-- Bloque SI Factoring --}}
                    <div id="bloqueFactoringSi" class="border rounded p-3 mb-3 bg-light" style="display: none;">
                        <h6 class="font-weight-bold text-primary mb-2" style="font-size: 13px;">
                            <i class="bi bi-building-check mr-1"></i> Antecedentes de Factoring (Obligatorios cuando Factoring = SI)
                        </h6>
                        <div class="form-row">
                            <div class="form-group col-md-4 mb-2">
                                <label class="font-weight-bold small" for="pagRutFactoring">RUT Factoring <span class="text-danger">*</span></label>
                                <input type="text" id="pagRutFactoring" class="form-control form-control-sm" placeholder="Ej: 76123456-K" maxlength="12" disabled>
                                <small class="text-muted">Sin puntos y con guion</small>
                            </div>
                            <div class="form-group col-md-5 mb-2">
                                <label class="font-weight-bold small" for="pagNombreFactoring">Nombre Factoring <span class="text-danger">*</span></label>
                                <input type="text" id="pagNombreFactoring" class="form-control form-control-sm" placeholder="Nombre entidad factoring" disabled>
                            </div>
                            <div class="form-group col-md-3 mb-2">
                                <label class="font-weight-bold small" for="pagFechaFactoring">Fecha Factoring <span class="text-danger">*</span></label>
                                <input type="date" id="pagFechaFactoring" class="form-control form-control-sm" disabled>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4 mb-0">
                                <label class="font-weight-bold small" for="pagNumeroTransferenciaFact">N° de Transferencia <span class="text-danger">*</span></label>
                                <input type="text" id="pagNumeroTransferenciaFact" class="form-control form-control-sm" placeholder="Ingrese N° de transferencia..." maxlength="100" disabled>
                            </div>
                            <div class="form-group col-md-5 mb-0">
                                <label class="font-weight-bold small" for="pagNumeroNominaFact">N° de Nómina <span class="text-danger">*</span></label>
                                <input type="text" id="pagNumeroNominaFact" class="form-control form-control-sm" placeholder="Ingrese N° de nómina..." maxlength="100" disabled>
                            </div>
                        </div>
                    </div>

                    {{-- Bloque NO Factoring (Pago Banco) --}}
                    <div id="bloqueFactoringNo" class="border rounded p-3 mb-2 bg-light" style="display: none;">
                        <h6 class="font-weight-bold text-success mb-2" style="font-size: 13px;">
                            <i class="bi bi-bank mr-1"></i> Antecedentes de Pago Bancario (Cuando Factoring = NO)
                        </h6>
                        <div class="form-row">
                            <div class="form-group col-md-4 mb-2">
                                <label class="font-weight-bold small" for="pagFechaPagoBanco">Fecha Pago Banco <span class="text-danger">*</span></label>
                                <input type="date" id="pagFechaPagoBanco" class="form-control form-control-sm" disabled>
                            </div>
                            <div class="form-group col-md-8 mb-2">
                                <label class="font-weight-bold small" for="pagObservacionesBanco">Observaciones</label>
                                <input type="text" id="pagObservacionesBanco" class="form-control form-control-sm" placeholder="Observaciones del pago bancario..." disabled>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4 mb-0">
                                <label class="font-weight-bold small" for="pagNumeroTransferencia">N° de Transferencia <span class="text-danger">*</span></label>
                                <input type="text" id="pagNumeroTransferencia" class="form-control form-control-sm" placeholder="Ingrese N° de transferencia..." maxlength="100" disabled>
                            </div>
                            <div class="form-group col-md-8 mb-0">
                                <label class="font-weight-bold small" for="pagNumeroNomina">N° de Nómina <span class="text-danger">*</span></label>
                                <input type="text" id="pagNumeroNomina" class="form-control form-control-sm" placeholder="Ingrese N° de nómina..." maxlength="100" disabled>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success font-weight-bold" id="btnGuardarPagoDefinitivo">
                        <i class="bi bi-check2-circle mr-1"></i> <span id="pagTextoBtnGuardar">GUARDAR PAGO</span>
                    </button>
                    <button type="button" class="btn btn-secondary" id="btnCancelarPagoDefinitivo">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =================================================================================
         MODAL DE DETALLE E HISTORIAL DE SEGUIMIENTO DE LA FACTURA
         ================================================================================= --}}
    <div class="modal fade" id="modalHistorialFactura" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white py-2">
                    <h5 class="modal-title font-weight-bold" style="font-size: 16px;">
                        <i class="bi bi-clock-history mr-2"></i>Historial de Seguimiento y Detalle – Factura N° <span id="histNumFactura"></span>
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="font-size: 13px;">
                    {{-- Resumen de Pago si se encuentra Pagada --}}
                    <div id="histContenedorPago" class="alert alert-success py-2 px-3 mb-3" style="display: none;">
                        <h6 class="font-weight-bold mb-1"><i class="bi bi-patch-check-fill mr-1"></i> Antecedentes del Pago Registrado:</h6>
                        <div id="histDetallePagoTexto" class="small"></div>
                    </div>

                    <h6 class="font-weight-bold text-secondary mb-2">Movimientos Históricos Registrados:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-striped mb-0">
                            <thead class="bg-secondary text-white text-center">
                                <tr>
                                    <th class="align-middle">Fecha y Hora</th>
                                    <th class="align-middle">Estado Anterior</th>
                                    <th class="align-middle">Estado Nuevo</th>
                                    <th class="align-middle">Motivo / Observaciones</th>
                                    <th class="align-middle">Usuario Responsable</th>
                                    <th class="align-middle">Perfil del Usuario</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyHistorialFactura">
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script @cspNonce>
        document.addEventListener('DOMContentLoaded', function () {
            var csrfToken = '{{ csrf_token() }}';
            var estadosPermitidos = @json($estadosPermitidos);
            var catalogoEstados = @json(\App\Models\PagoFactura::ESTADOS_FINANZAS);
            var puedeRegistrarPago = {{ $puedeRegistrarPago ? 'true' : 'false' }};

            var urlBaseOficio = '{{ url("pago_factura/oficio") }}';
            var urlBaseAccion = '{{ url("pago_factura") }}';

            var idOficioActivo = null;
            var btnExportarExcel = document.getElementById('btnExportarExcel');
            var formFiltrosFacturas = document.getElementById('formFiltrosFacturas');

            if (btnExportarExcel && formFiltrosFacturas) {
                btnExportarExcel.addEventListener('click', function () {
                    var params = new URLSearchParams(new FormData(formFiltrosFacturas)).toString();
                    var baseUrl = '{{ route("pago_factura.exportar_excel") }}';
                    this.href = params ? (baseUrl + '?' + params) : baseUrl;
                });
            }
            var facturasCacheOficio = {};

            var tbodyFacturasOficio = document.getElementById('tbodyFacturasOficio');

            function formatearRutInput(valor) {
                var limpio = String(valor || '').replace(/[^0-9kK]/g, '').toUpperCase();
                if (limpio.length < 2) return limpio;
                return limpio.slice(0, -1) + '-' + limpio.slice(-1);
            }

            var inputRutFactoring = document.getElementById('pagRutFactoring');
            if (inputRutFactoring) {
                inputRutFactoring.addEventListener('input', function () {
                    this.value = formatearRutInput(this.value);
                });
            }

            function badgeEstadoHtml(estado, motivoDevolucion, idPago) {
                var est = estado || 'PENDIENTE DE REVISION';
                var clase = 'badge-warning text-dark';
                var texto = catalogoEstados[est] || 'Pendiente de Revisión';

                if (est === 'REVISADO SIN OBSERVACIONES') {
                    clase = 'badge-primary';
                } else if (est === 'REVISADO CON OBSERVACIONES') {
                    clase = 'badge-info';
                } else if (est === 'DEVUELTO ANTECEDENTES' || est === 'DEVUELTO OFICINA RIESGOS') {
                    clase = 'badge-danger';
                } else if (est === 'PAGO RECHAZADO') {
                    clase = 'badge-dark';
                } else if (est === 'PAGADO') {
                    clase = 'badge-success';
                }

                var html = '';
                if (est === 'DEVUELTO OFICINA RIESGOS' && idPago) {
                    html = '<button type="button" class="btn btn-sm btn-danger text-white font-weight-bold btn-ver-devolucion-riesgos px-2 py-1" ' +
                           'data-id-pago="' + idPago + '" title="Clic para consultar Devolución Of. de Tesorería" style="font-size: 12px;">' +
                           escaparHtml(texto) + '</button>';
                } else if (est === 'DEVUELTO ANTECEDENTES' && idPago) {
                    html = '<button type="button" class="btn btn-sm btn-danger text-white font-weight-bold btn-ver-devolucion-depto px-2 py-1" ' +
                           'data-id-pago="' + idPago + '" title="Clic para consultar Devolver Antecedentes de Factura" style="font-size: 12px;">' +
                           escaparHtml(texto) + '</button>';
                } else if (est === 'REVISADO CON OBSERVACIONES' && idPago) {
                    html = '<button type="button" class="btn btn-sm btn-info text-white font-weight-bold btn-ver-revisado-obs px-2 py-1" ' +
                           'data-id-pago="' + idPago + '" title="Clic para consultar Observaciones de Revisión" style="font-size: 12px;">' +
                           escaparHtml(texto) + '</button>';
                } else {
                    html = '<span class="badge ' + clase + ' px-2 py-1" style="font-size: 12px;">' + escaparHtml(texto) + '</span>';
                }
                return html;
            }

            function escaparHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function actualizarIndicadoresYFilaOficio(data) {
                if (data && data.indicadores) {
                    var elTotal  = document.getElementById('kpiTotalRecibidas');
                    var elPend   = document.getElementById('kpiPendientes');
                    var elRev    = document.getElementById('kpiRevisadas');
                    var elRevObs = document.getElementById('kpiRevisadasObs');
                    var elDev    = document.getElementById('kpiDevueltas');
                    var elDevR   = document.getElementById('kpiDevueltasRiesgos');
                    var elRech   = document.getElementById('kpiRechazadas');
                    var elPag    = document.getElementById('kpiPagadas');
                    if (elTotal)  elTotal.textContent  = data.indicadores.total_recibidas;
                    if (elPend)   elPend.textContent   = data.indicadores.pendientes;
                    if (elRev)    elRev.textContent    = data.indicadores.revisadas;
                    if (elRevObs) elRevObs.textContent = data.indicadores.revisadas_obs;
                    if (elDev)    elDev.textContent    = data.indicadores.devueltas;
                    if (elDevR)   elDevR.textContent   = data.indicadores.devueltas_riesgos;
                    if (elRech)   elRech.textContent   = data.indicadores.rechazadas;
                    if (elPag)    elPag.textContent    = data.indicadores.pagadas;

                    var mTotal  = document.getElementById('kpiMontoTotalRecibidas');
                    var mPend   = document.getElementById('kpiMontoPendientes');
                    var mRev    = document.getElementById('kpiMontoRevisadas');
                    var mRevObs = document.getElementById('kpiMontoRevisadasObs');
                    var mDev    = document.getElementById('kpiMontoDevueltas');
                    var mDevR   = document.getElementById('kpiMontoDevueltasRiesgos');
                    var mRech   = document.getElementById('kpiMontoRechazadas');
                    var mPag    = document.getElementById('kpiMontoPagadas');
                    if (mTotal  && data.indicadores.monto_total_recibidas)   mTotal.textContent  = data.indicadores.monto_total_recibidas;
                    if (mPend   && data.indicadores.monto_pendientes)        mPend.textContent   = data.indicadores.monto_pendientes;
                    if (mRev    && data.indicadores.monto_revisadas)         mRev.textContent    = data.indicadores.monto_revisadas;
                    if (mRevObs && data.indicadores.monto_revisadas_obs)     mRevObs.textContent = data.indicadores.monto_revisadas_obs;
                    if (mDev    && data.indicadores.monto_devueltas)         mDev.textContent    = data.indicadores.monto_devueltas;
                    if (mDevR   && data.indicadores.monto_devueltas_riesgos) mDevR.textContent   = data.indicadores.monto_devueltas_riesgos;
                    if (mRech   && data.indicadores.monto_rechazadas)        mRech.textContent   = data.indicadores.monto_rechazadas;
                    if (mPag    && data.indicadores.monto_pagadas)           mPag.textContent    = data.indicadores.monto_pagadas;
                }

                if (data && data.cabecera && idOficioActivo) {
                    var fila = document.getElementById('fila-oficio-' + idOficioActivo);
                    if (fila) {
                        var cTot    = fila.querySelector('.col-total-facturas');
                        var cAct    = fila.querySelector('.col-ultima-actualizacion');
                        var cPen    = fila.querySelector('.col-facturas-pendientes');
                        var cRev    = fila.querySelector('.col-facturas-revisadas');
                        var cRevObs = fila.querySelector('.col-facturas-revisadas-obs');
                        var cDev    = fila.querySelector('.col-facturas-devueltas');
                        var cDevR   = fila.querySelector('.col-facturas-devueltas-riesgos');
                        var cRech   = fila.querySelector('.col-facturas-rechazadas');
                        var cPag    = fila.querySelector('.col-facturas-pagadas');
                        var cMon    = fila.querySelector('.col-monto-total');
                        if (cAct && data.cabecera.ultima_actualizacion_format) cAct.textContent = data.cabecera.ultima_actualizacion_format;
                        if (cTot)    cTot.textContent    = data.cabecera.total_facturas;
                        if (cPen)    cPen.textContent    = data.cabecera.pendientes;
                        if (cRev)    cRev.textContent    = data.cabecera.revisadas;
                        if (cRevObs) cRevObs.textContent = data.cabecera.revisadas_obs;
                        if (cDev)    cDev.textContent    = data.cabecera.devueltas;
                        if (cDevR)   cDevR.textContent   = data.cabecera.devueltas_riesgos;
                        if (cRech)   cRech.textContent   = data.cabecera.rechazadas;
                        if (cPag)    cPag.textContent    = data.cabecera.pagadas;
                        if (cMon)    cMon.textContent    = data.cabecera.monto_total_format;
                        fila.classList.toggle('fila-pendientes-revision', Number(data.cabecera.pendientes || 0) !== 0);
                    }
                }
            }

            function renderizarModalOficio(data) {
                if (!data || !data.ok) return;

                document.getElementById('cabDepartamento').textContent     = data.cabecera.departamento || '-';
                document.getElementById('cabNumeroOficio').textContent     = data.cabecera.numero_oficio || '-';
                document.getElementById('cabFechaOficio').textContent      = data.cabecera.fecha_oficio || '-';
                document.getElementById('cabTipoDocumento').textContent    = data.cabecera.tipo_documento || '-';
                document.getElementById('cabTotalFacturas').textContent    = data.cabecera.total_facturas + ' factura(s)';
                document.getElementById('cabMontoTotalOficio').textContent = data.cabecera.monto_total_format || '$ 0';

                // Calcular también en cliente como respaldo inmediato
                var sumaTotalCalc = 0;
                var sumaPagadoCalc = 0;
                if (data.facturas && data.facturas.length > 0) {
                    data.facturas.forEach(function (item) {
                        var m = Number(item.monto_factura_raw || 0);
                        sumaTotalCalc += m;
                        if ((item.estado_finanzas || '') === 'PAGADO') {
                            sumaPagadoCalc += m;
                        }
                    });
                }
                var sumaPorPagarCalc = Math.max(0, sumaTotalCalc - sumaPagadoCalc);
                var fmtPagado = data.cabecera.monto_pagado_format || ('$ ' + sumaPagadoCalc.toLocaleString('de-DE'));
                var fmtPorPagar = data.cabecera.monto_por_pagar_format || ('$ ' + sumaPorPagarCalc.toLocaleString('de-DE'));

                var elPagadoL8 = document.getElementById('cabMontoPagadoL8');
                var elPorPagarL8 = document.getElementById('cabMontoPorPagarL8');
                if (elPagadoL8) elPagadoL8.textContent = fmtPagado;
                if (elPorPagarL8) elPorPagarL8.textContent = fmtPorPagar;

                actualizarIndicadoresYFilaOficio(data);

                facturasCacheOficio = {};
                var filasHtml = '';

                if (!data.facturas || data.facturas.length === 0) {
                    filasHtml = '<tr><td colspan="11" class="text-center text-muted py-3">No hay facturas asociadas a este oficio.</td></tr>';
                } else {
                    data.facturas.forEach(function (f) {
                        facturasCacheOficio[f.id_pago] = f;
                        var est = f.estado_finanzas || 'PENDIENTE DE REVISION';
                        var estaPagada = (est === 'PAGADO');

                        var selectDisabled = (estadosPermitidos.length === 0) ? 'disabled' : '';
                        var opcionesHtml = '';
                        if (estadosPermitidos.indexOf(est) === -1) {
                            opcionesHtml += '<option value="' + escaparHtml(est) + '" selected disabled hidden>' + escaparHtml(catalogoEstados[est] || est) + '</option>';
                        }
                        estadosPermitidos.forEach(function (codEstado) {
                            var labelEstado = catalogoEstados[codEstado] || codEstado;
                            opcionesHtml += '<option value="' + escaparHtml(codEstado) + '" ' + (est === codEstado ? 'selected' : '') + '>' + escaparHtml(labelEstado) + '</option>';
                        });

                        var selectorHtml =
                            '<div class="d-flex align-items-center justify-content-center">' +
                                '<select class="form-control form-control-sm mr-1 select-accion-factura" ' +
                                    'data-id-pago="' + f.id_pago + '" ' +
                                    'data-estado-actual="' + est + '" ' +
                                    'style="width: 205px; font-weight: 600;" ' + selectDisabled + '>' +
                                    opcionesHtml +
                                '</select>' +
                                checkboxPagoHtml(f, est) +
                                '<button type="button" class="btn btn-sm btn-outline-dark btn-ver-historial" data-id-pago="' + f.id_pago + '" title="Ver Historial y Detalle">' +
                                    '<i class="bi bi-clock-history"></i>' +
                                '</button>' +
                            '</div>';

                        filasHtml +=
                            '<tr>' +
                                '<td class="text-center font-weight-bold align-middle">' + f.id_pago + '</td>' +
                                '<td class="text-center font-weight-bold text-primary align-middle">' + escaparHtml(f.numero_orden_compra) + '</td>' +
                                '<td class="text-center font-weight-bold align-middle">' + escaparHtml(f.numero_factura) + '</td>' +
                                '<td class="text-center align-middle">' + escaparHtml(f.rut_proveedor) + '</td>' +
                                '<td class="align-middle">' + escaparHtml(f.razon_social) + '</td>' +
                                '<td class="text-center align-middle">' + escaparHtml(f.fecha_factura) + '</td>' +
                                '<td class="text-right font-weight-bold align-middle" style="white-space: nowrap;">' + escaparHtml(f.monto_factura_format) + '</td>' +
                                '<td class="text-center align-middle">' +
                                    (f.factura_anulada
                                        ? '<span class="badge badge-danger px-2 py-1" style="font-size: 12px;">SI</span>'
                                        : '<span class="badge badge-secondary px-2 py-1" style="font-size: 12px;">NO</span>') +
                                '</td>' +
                                '<td class="text-center align-middle">' + badgeEstadoHtml(est, f.motivo_devolucion, f.id_pago) + '</td>' +
                                '<td class="text-center align-middle small">' +
                                    escaparHtml(f.fecha_ultima_gestion) +
                                    '<div class="text-muted" style="font-size: 11px;">' + escaparHtml(f.usuario_ultima_gestion) + '</div>' +
                                '</td>' +
                                '<td class="text-center align-middle">' + selectorHtml + '</td>' +
                            '</tr>';
                    });
                }

                tbodyFacturasOficio.innerHTML = filasHtml;
                cabeceraOficioActual = data.cabecera || null;
                actualizarSeleccionPagoMasivo();
            }

            // ── PAGO MASIVO: checkbox por factura y control de selección ──
            var cabeceraOficioActual = null;
            var modoPagoMasivo = false;
            var facturasPagoMasivo = [];

            function esElegiblePagoMasivo(f, est) {
                return puedeRegistrarPago &&
                    est === 'REVISADO SIN OBSERVACIONES' &&
                    !f.pago_finanza &&
                    Number(f.monto_factura_raw || 0) > 0;
            }

            function checkboxPagoHtml(f, est) {
                if (!puedeRegistrarPago) return '';
                var elegible = esElegiblePagoMasivo(f, est);
                var titulo = elegible
                    ? 'Seleccionar para pago masivo'
                    : (est === 'PAGADO' || f.pago_finanza ? 'Factura ya pagada: no seleccionable'
                        : (est === 'DEVUELTO ANTECEDENTES' ? 'Factura devuelta: no seleccionable para pago'
                            : (est === 'PENDIENTE DE REVISION' ? 'Factura pendiente de revisión: debe estar Revisada sin observaciones para pagarse' : 'No seleccionable para pago')));
                return '<input type="checkbox" class="chk-pago-masivo mx-1" data-id-pago="' + f.id_pago + '" ' +
                    'title="' + titulo + '" ' +
                    'style="width: 17px; height: 17px; cursor: ' + (elegible ? 'pointer' : 'not-allowed') + '; ' + (elegible ? '' : 'opacity: .35;') + '" ' +
                    (elegible ? '' : 'disabled') + '>';
            }

            function obtenerSeleccionPagoMasivo() {
                if (!tbodyFacturasOficio) return [];
                return Array.prototype.slice.call(tbodyFacturasOficio.querySelectorAll('.chk-pago-masivo:checked:not(:disabled)'))
                    .map(function (chk) { return facturasCacheOficio[chk.getAttribute('data-id-pago')]; })
                    .filter(function (f) { return !!f; });
            }

            function formatearPesos(n) {
                return '$ ' + Math.round(Number(n) || 0).toLocaleString('de-DE');
            }

            function actualizarSeleccionPagoMasivo() {
                var seleccion = obtenerSeleccionPagoMasivo();
                var cant = seleccion.length;
                var elegibles = tbodyFacturasOficio ? tbodyFacturasOficio.querySelectorAll('.chk-pago-masivo:not(:disabled)').length : 0;

                var cont1 = document.getElementById('contadorFacturasSeleccionadas');
                var cont2 = document.getElementById('contadorBtnPagoMasivo');
                var btn = document.getElementById('btnPagarFacturasSeleccionadas');
                var chkTodas = document.getElementById('chkTodasFacturasPago');

                if (cont1) cont1.textContent = cant;
                if (cont2) cont2.textContent = cant;
                if (btn) btn.disabled = (cant === 0);
                if (chkTodas) {
                    chkTodas.disabled = (elegibles === 0);
                    chkTodas.checked = (elegibles > 0 && cant === elegibles);
                    chkTodas.indeterminate = (cant > 0 && cant < elegibles);
                }
            }

            if (tbodyFacturasOficio) {
                tbodyFacturasOficio.addEventListener('change', function (e) {
                    if (e.target.classList && e.target.classList.contains('chk-pago-masivo')) {
                        actualizarSeleccionPagoMasivo();
                    }
                });
            }

            var chkTodasFacturasPago = document.getElementById('chkTodasFacturasPago');
            if (chkTodasFacturasPago) {
                chkTodasFacturasPago.addEventListener('change', function () {
                    var marcar = this.checked;
                    tbodyFacturasOficio.querySelectorAll('.chk-pago-masivo:not(:disabled)').forEach(function (chk) {
                        chk.checked = marcar;
                    });
                    actualizarSeleccionPagoMasivo();
                });
            }

            // Ajusta el formulario REGISTRO DE PAGO DE FACTURA a modalidad individual o masiva
            function configurarModalPago(masivo) {
                modoPagoMasivo = !!masivo;
                document.getElementById('pagTituloModal').textContent = masivo ? 'REGISTRO DE PAGO MASIVO DE FACTURAS' : 'REGISTRO DE PAGO DE FACTURA';
                document.getElementById('pagTextoBtnGuardar').textContent = masivo ? 'GUARDAR PAGO MASIVO' : 'GUARDAR PAGO';
                document.getElementById('pagCardMasivo').style.display = masivo ? 'block' : 'none';
                document.getElementById('pagCardIndividual').style.display = masivo ? 'none' : 'block';
                if (!masivo) facturasPagoMasivo = [];
            }

            var btnPagarFacturasSeleccionadas = document.getElementById('btnPagarFacturasSeleccionadas');
            if (btnPagarFacturasSeleccionadas) {
                btnPagarFacturasSeleccionadas.addEventListener('click', function () {
                    var seleccion = obtenerSeleccionPagoMasivo();
                    if (seleccion.length === 0) return;

                    facturasPagoMasivo = seleccion;
                    configurarModalPago(true);

                    var total = seleccion.reduce(function (acc, f) { return acc + Number(f.monto_factura_raw || 0); }, 0);
                    document.getElementById('pagIdPago').value = '';
                    document.getElementById('pagMasivoOficio').value = cabeceraOficioActual ? cabeceraOficioActual.numero_oficio : '';
                    document.getElementById('pagMasivoCantidad').value = seleccion.length + ' factura(s)';
                    document.getElementById('pagMasivoTotal').value = formatearPesos(total);
                    document.getElementById('pagMasivoDetalle').innerHTML = '<strong>Facturas:</strong> ' + seleccion.map(function (f) {
                        return 'N° ' + escaparHtml(f.numero_factura) + ' (' + escaparHtml(f.monto_factura_format) + ')';
                    }).join(' · ');

                    document.getElementById('pagFechaPagoFactura').value = '{{ date("Y-m-d") }}';
                    var selFact = document.getElementById('pagFactoringSelect');
                    selFact.value = '';
                    actualizarCamposFactoring('');

                    var alertaPag = document.getElementById('alertaErrorPago');
                    if (alertaPag) alertaPag.style.display = 'none';

                    $('#modalPagarFactura').modal('show');
                });
            }

            var queryFiltrosActivos = window.location.search || '';

            function cargarFacturasDeOficio(idOficio) {
                idOficioActivo = idOficio;
                tbodyFacturasOficio.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted"><i class="bi bi-hourglass-split mr-1"></i> Cargando facturas del oficio...</td></tr>';
                $('#modalGestionFacturas').modal('show');

                fetch(urlBaseOficio + '/' + idOficio + '/facturas' + queryFiltrosActivos, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    renderizarModalOficio(data);
                })
                .catch(function () {
                    tbodyFacturasOficio.innerHTML = '<tr><td colspan="10" class="text-center text-danger py-3">Error al cargar las facturas del oficio.</td></tr>';
                });
            }

            // Botones GESTIONAR FACTURAS en el listado general
            document.querySelectorAll('.btn-gestionar-facturas').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var idOficio = this.getAttribute('data-id-oficio');
                    cargarFacturasDeOficio(idOficio);
                });
            });

            var motivoCorreccionPago = '';

            // Permitir escribir en inputs de SweetAlert abiertos sobre modales Bootstrap
            if ($.fn.modal && $.fn.modal.Constructor && $.fn.modal.Constructor.prototype) {
                $.fn.modal.Constructor.prototype._enforceFocus = function () {};
                $.fn.modal.Constructor.prototype.enforceFocus = function () {};
            }

            // Eventos dentro de la tabla de facturas del modal
            if (tbodyFacturasOficio) {
                tbodyFacturasOficio.addEventListener('change', function (e) {
                    var select = e.target.closest('.select-accion-factura');
                    if (!select) return;

                    var idPago = select.getAttribute('data-id-pago');
                    var estadoAnterior = select.getAttribute('data-estado-actual');
                    var nuevoEstado = select.value;
                    var factura = facturasCacheOficio[idPago];

                    if (!factura) return;

                    motivoCorreccionPago = '';

                    // Corrección de seguridad: modificar una factura que ya está PAGADA
                    if (estadoAnterior === 'PAGADO' && nuevoEstado !== 'PAGADO') {
                        select.value = estadoAnterior;
                        if (typeof Swal === 'undefined') {
                            var motivoPrompt = prompt('¿Modificar la condición de esta factura PAGADA? Se anulará el registro de pago. Indique el motivo de la corrección:');
                            if (!motivoPrompt || !motivoPrompt.trim()) return;
                            motivoCorreccionPago = motivoPrompt.trim();
                            select.value = nuevoEstado;
                            procesarCambioEstadoFactura(select, idPago, estadoAnterior, nuevoEstado, factura);
                            return;
                        }
                        Swal.fire({
                            icon: 'warning',
                            title: '¿Modificar factura PAGADA?',
                            html: 'Factura N° <b>' + escaparHtml(factura.numero_factura) + '</b> pasará de <b>Pagado</b> a <b>' +
                                  escaparHtml(select.querySelector('option[value="' + nuevoEstado + '"]').textContent) + '</b>.<br>' +
                                  '<small class="text-danger">Se anulará el registro de pago actual y el cambio quedará registrado en el historial.</small>',
                            input: 'textarea',
                            inputLabel: 'Motivo de la corrección (obligatorio)',
                            inputPlaceholder: 'Ej: Se marcó como pagada por error...',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            confirmButtonText: 'Sí, modificar',
                            cancelButtonText: 'Cancelar',
                            didOpen: function () {
                                // El modal Bootstrap abierto retiene el foco; se libera para poder escribir
                                $(document).off('focusin.bs.modal');
                                var inp = Swal.getInput();
                                if (inp) setTimeout(function () { inp.focus(); }, 50);
                            },
                            inputValidator: function (v) {
                                if (!v || !v.trim()) return 'Debe indicar el motivo de la corrección.';
                            }
                        }).then(function (res) {
                            if (!res.isConfirmed) return;
                            motivoCorreccionPago = res.value.trim();
                            select.value = nuevoEstado;
                            procesarCambioEstadoFactura(select, idPago, estadoAnterior, nuevoEstado, factura);
                        });
                        return;
                    }

                    procesarCambioEstadoFactura(select, idPago, estadoAnterior, nuevoEstado, factura);
                });

                function procesarCambioEstadoFactura(select, idPago, estadoAnterior, nuevoEstado, factura) {
                    // 5.1 REVISADO SIN OBSERVACIONES, PENDIENTE DE REVISION o PAGO RECHAZADO
                    if (nuevoEstado === 'REVISADO SIN OBSERVACIONES' || nuevoEstado === 'PENDIENTE DE REVISION' || nuevoEstado === 'PAGO RECHAZADO') {
                        select.disabled = true;
                        fetch(urlBaseAccion + '/' + idPago + '/revisar' + queryFiltrosActivos, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                _token: csrfToken,
                                estado_finanzas: nuevoEstado,
                                motivo_correccion: motivoCorreccionPago
                            })
                        })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (!data || !data.ok) {
                                select.value = estadoAnterior;
                                select.disabled = false;
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire('Atención', (data && data.message) ? data.message : 'No se pudo actualizar el estado.', 'error');
                                } else {
                                    alert((data && data.message) ? data.message : 'No se pudo actualizar el estado.');
                                }
                                return;
                            }
                            renderizarModalOficio(data);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Estado actualizado',
                                    text: 'Factura N° ' + factura.numero_factura + ' actualizada individualmente.',
                                    timer: 1400,
                                    showConfirmButton: false
                                });
                            }
                        })
                        .catch(function () {
                            select.value = estadoAnterior;
                            select.disabled = false;
                        });
                        return;
                    }

                    // 5.2 DEVOLVER ANTECEDENTES, DEVOLVER OF. DE RIESGOS o REVISADO CON OBSERVACIONES -> Abrir modal
                    if (nuevoEstado === 'DEVUELTO ANTECEDENTES' || nuevoEstado === 'DEVUELTO OFICINA RIESGOS' || nuevoEstado === 'REVISADO CON OBSERVACIONES') {
                        // Restaurar visualmente el select hasta que confirme en el sub-modal
                        select.value = estadoAnterior;

                        var esDevolucionRiesgos = (nuevoEstado === 'DEVUELTO OFICINA RIESGOS');
                        var esRevisadoObs = (nuevoEstado === 'REVISADO CON OBSERVACIONES');
                        document.getElementById('devTipoDevolucion').value = esRevisadoObs ? 'REVISADO_OBS' : (esDevolucionRiesgos ? 'RIESGOS' : 'DEPTO');
                        document.getElementById('devTituloModal').textContent = esRevisadoObs
                            ? 'REVISADO CON OBSERVACIONES'
                            : (esDevolucionRiesgos ? 'DEVOLVER A OFICINA DE PROCESOS Y RIESGOS' : 'DEVOLVER ANTECEDENTES DE FACTURA');

                        var devHeader = document.getElementById('devModalHeader');
                        var btnGuardarDev = document.getElementById('btnGuardarDevolucion');
                        if (devHeader) {
                            devHeader.className = esRevisadoObs ? 'modal-header bg-info text-white' : 'modal-header bg-danger text-white';
                        }
                        if (btnGuardarDev) {
                            btnGuardarDev.className = esRevisadoObs ? 'btn btn-info font-weight-bold' : 'btn btn-danger font-weight-bold';
                            btnGuardarDev.innerHTML = esRevisadoObs
                                ? '<i class="bi bi-check2-circle mr-1"></i> GUARDAR OBSERVACIÓN'
                                : '<i class="bi bi-send-exclamation mr-1"></i> GUARDAR DEVOLUCIÓN';
                        }
                        document.getElementById('devLabelFecha').textContent = esRevisadoObs ? 'Fecha de Revisión' : 'Fecha de Devolución';
                        document.getElementById('devLabelMotivo').textContent = esRevisadoObs ? 'Observaciones' : 'Motivo de Devolución';
                        document.getElementById('devMotivoDevolucion').placeholder = esRevisadoObs
                            ? 'Describa las observaciones detectadas en la revisión de la factura...'
                            : 'Describa detalladamente el motivo de la devolución para que el departamento de origen pueda subsanar los antecedentes...';
                        document.getElementById('devAyudaMotivo').textContent = esRevisadoObs
                            ? 'Esta observación afectará únicamente a esta factura y quedará registrada en su historial.'
                            : 'Esta devolución afectará únicamente a esta factura y será visible para el departamento remitente.';
                        var bloqueAnul = document.getElementById('bloqueFacturaAnuladaDev');
                        if (bloqueAnul) bloqueAnul.style.display = esRevisadoObs ? 'none' : 'block';

                        document.getElementById('devIdPago').value = factura.id_pago;
                        document.getElementById('devNumeroFactura').value = factura.numero_factura;
                        document.getElementById('devRutProveedor').value = factura.rut_proveedor;
                        document.getElementById('devRazonSocial').value = factura.razon_social;
                        document.getElementById('devFechaDevolucion').value = '{{ date("Y-m-d") }}';
                        document.getElementById('devMotivoDevolucion').value = motivoCorreccionPago || (esDevolucionRiesgos ? '' : (factura.motivo_devolucion || ''));
                        document.getElementById('devFacturaAnulada').checked = false;
                        var alertaDev = document.getElementById('alertaErrorDevolver');
                        if (alertaDev) alertaDev.style.display = 'none';

                        $('#modalDevolverFactura').modal('show');
                        return;
                    }

                    // 5.3 PAGADO -> Abrir modal de registro de pago
                    if (nuevoEstado === 'PAGADO') {
                        select.value = estadoAnterior;

                        document.getElementById('pagIdPago').value = factura.id_pago;
                        document.getElementById('pagNumeroFactura').value = factura.numero_factura;
                        document.getElementById('pagRutProveedor').value = factura.rut_proveedor;
                        document.getElementById('pagRazonSocial').value = factura.razon_social;
                        document.getElementById('pagMontoFactura').value = factura.monto_factura_format;
                        document.getElementById('pagFechaPagoFactura').value = '{{ date("Y-m-d") }}';

                        var selFact = document.getElementById('pagFactoringSelect');
                        selFact.value = '';
                        actualizarCamposFactoring('');

                        var alertaPag = document.getElementById('alertaErrorPago');
                        if (alertaPag) alertaPag.style.display = 'none';

                        configurarModalPago(false);
                        $('#modalPagarFactura').modal('show');
                        return;
                    }
                }

                tbodyFacturasOficio.addEventListener('click', function (e) {
                    var btnDevTes = e.target.closest('.btn-ver-devolucion-riesgos');
                    if (btnDevTes) {
                        var idPagoTes = btnDevTes.getAttribute('data-id-pago');
                        var factTes = facturasCacheOficio[idPagoTes];
                        if (!factTes) return;
                        var det = factTes.devolucion_riesgos || {};
                        document.getElementById('conTesTituloModal').textContent = 'Devolución Of. de Tesorería';
                        document.getElementById('conTesNumeroFactura').value = factTes.numero_factura || '-';
                        document.getElementById('conTesRutProveedor').value = factTes.rut_proveedor || '-';
                        document.getElementById('conTesRazonSocial').value = factTes.razon_social || '-';
                        document.getElementById('conTesFechaDevolucion').value = det.fecha_devolucion || factTes.fecha_devolucion || '-';
                        document.getElementById('conTesUsuario').value = det.usuario || factTes.usuario_ultima_gestion || '-';
                        document.getElementById('conTesMotivo').value = det.motivo || factTes.motivo_devolucion || '-';
                        $('#modalConsultaDevolucionTesoreria').modal('show');
                        return;
                    }

                    var btnDevDepto = e.target.closest('.btn-ver-devolucion-depto');
                    if (btnDevDepto) {
                        var idPagoDep = btnDevDepto.getAttribute('data-id-pago');
                        var factDep = facturasCacheOficio[idPagoDep];
                        if (!factDep) return;
                        var detDep = factDep.devolucion_depto || {};
                        document.getElementById('conTesTituloModal').textContent = 'Devolver Antecedentes de Factura';
                        document.getElementById('conTesNumeroFactura').value = factDep.numero_factura || '-';
                        document.getElementById('conTesRutProveedor').value = factDep.rut_proveedor || '-';
                        document.getElementById('conTesRazonSocial').value = factDep.razon_social || '-';
                        document.getElementById('conTesFechaDevolucion').value = detDep.fecha_devolucion || factDep.fecha_devolucion || '-';
                        document.getElementById('conTesUsuario').value = detDep.usuario || factDep.usuario_ultima_gestion || '-';
                        document.getElementById('conTesMotivo').value = detDep.motivo || factDep.motivo_devolucion || '-';
                        $('#modalConsultaDevolucionTesoreria').modal('show');
                        return;
                    }

                    var btnRevObs = e.target.closest('.btn-ver-revisado-obs');
                    if (btnRevObs) {
                        var idPagoObs = btnRevObs.getAttribute('data-id-pago');
                        var factObs = facturasCacheOficio[idPagoObs];
                        if (!factObs) return;
                        var detObs = factObs.revisado_obs || {};
                        document.getElementById('conTesTituloModal').textContent = 'Revisado con Observaciones';
                        document.getElementById('conTesNumeroFactura').value = factObs.numero_factura || '-';
                        document.getElementById('conTesRutProveedor').value = factObs.rut_proveedor || '-';
                        document.getElementById('conTesRazonSocial').value = factObs.razon_social || '-';
                        document.getElementById('conTesFechaDevolucion').value = detObs.fecha_devolucion || factObs.fecha_ultima_gestion || '-';
                        document.getElementById('conTesUsuario').value = detObs.usuario || factObs.usuario_ultima_gestion || '-';
                        document.getElementById('conTesMotivo').value = detObs.motivo || factObs.motivo_devolucion || '-';
                        $('#modalConsultaDevolucionTesoreria').modal('show');
                        return;
                    }

                    var btnHist = e.target.closest('.btn-ver-historial');
                    if (!btnHist) return;

                    var idPago = btnHist.getAttribute('data-id-pago');
                    var factura = facturasCacheOficio[idPago];
                    if (!factura) return;

                    mostrarModalHistorial(factura);
                });
            }

            function cerrarModalConsultaTes() {
                $('#modalConsultaDevolucionTesoreria').modal('hide');
            }
            document.getElementById('btnCerrarConsultaTes').addEventListener('click', cerrarModalConsultaTes);
            document.getElementById('btnCerrarXConsultaTes').addEventListener('click', cerrarModalConsultaTes);

            // ── Lógica Sub-Modal 5.2: DEVOLVER ANTECEDENTES ──
            function cerrarModalDevolver() {
                $('#modalDevolverFactura').modal('hide');
            }
            document.getElementById('btnCancelarDevolucion').addEventListener('click', cerrarModalDevolver);
            document.getElementById('btnCerrarXDevolver').addEventListener('click', cerrarModalDevolver);

            document.getElementById('btnGuardarDevolucion').addEventListener('click', function () {
                var idPago = document.getElementById('devIdPago').value;
                var tipoDev = document.getElementById('devTipoDevolucion').value || 'DEPTO';
                var motivo = document.getElementById('devMotivoDevolucion').value.trim();
                var fechaDev = document.getElementById('devFechaDevolucion').value;
                var facturaAnulada = !!document.getElementById('devFacturaAnulada').checked;
                var alertaDev = document.getElementById('alertaErrorDevolver');

                if (!motivo) {
                    alertaDev.textContent = 'El motivo de devolución es obligatorio.';
                    alertaDev.style.display = 'block';
                    return;
                }

                var btn = this;
                btn.disabled = true;

                var endpointDev = (tipoDev === 'REVISADO_OBS')
                    ? '/revisar-observaciones'
                    : ((tipoDev === 'RIESGOS') ? '/devolver-riesgos' : '/devolver');
                fetch(urlBaseAccion + '/' + idPago + endpointDev + queryFiltrosActivos, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        _token: csrfToken,
                        motivo_devolucion: motivo,
                        fecha_devolucion: fechaDev,
                        factura_anulada: facturaAnulada
                    })
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    btn.disabled = false;
                    if (!data || !data.ok) {
                        alertaDev.textContent = (data && data.message) ? data.message : 'Error al registrar la devolución.';
                        alertaDev.style.display = 'block';
                        return;
                    }
                    cerrarModalDevolver();
                    renderizarModalOficio(data);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Factura devuelta',
                            text: 'Se registró el motivo de devolución únicamente para la factura seleccionada.',
                            timer: 1800,
                            showConfirmButton: false
                        });
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    alertaDev.textContent = 'Error de conexión al guardar la devolución.';
                    alertaDev.style.display = 'block';
                });
            });

            // ── Lógica Sub-Modal 5.3: REGISTRO DE PAGO DE FACTURA ──
            var selectFactoring = document.getElementById('pagFactoringSelect');
            var bloqueFactoringSi = document.getElementById('bloqueFactoringSi');
            var bloqueFactoringNo = document.getElementById('bloqueFactoringNo');

            var inpRutFact = document.getElementById('pagRutFactoring');
            var inpNomFact = document.getElementById('pagNombreFactoring');
            var inpFecFact = document.getElementById('pagFechaFactoring');
            var inpNumTransfFact = document.getElementById('pagNumeroTransferenciaFact');
            var inpNumNominaFact = document.getElementById('pagNumeroNominaFact');
            var inpFecBanco = document.getElementById('pagFechaPagoBanco');
            var inpObsBanco = document.getElementById('pagObservacionesBanco');
            var inpNumTransf = document.getElementById('pagNumeroTransferencia');
            var inpNumNomina = document.getElementById('pagNumeroNomina');

            function actualizarCamposFactoring(valor) {
                if (valor === 'SI') {
                    bloqueFactoringSi.style.display = 'block';
                    bloqueFactoringNo.style.display = 'none';

                    inpRutFact.disabled = false;
                    inpNomFact.disabled = false;
                    inpFecFact.disabled = false;
                    inpNumTransfFact.disabled = false;
                    inpNumNominaFact.disabled = false;

                    // Deshabilitar y limpiar alternativa NO seleccionada
                    inpFecBanco.value = '';
                    inpObsBanco.value = '';
                    inpNumTransf.value = '';
                    inpNumNomina.value = '';
                    inpFecBanco.disabled = true;
                    inpObsBanco.disabled = true;
                    inpNumTransf.disabled = true;
                    inpNumNomina.disabled = true;
                } else if (valor === 'NO') {
                    bloqueFactoringSi.style.display = 'none';
                    bloqueFactoringNo.style.display = 'block';

                    inpFecBanco.disabled = false;
                    inpObsBanco.disabled = false;
                    inpNumTransf.disabled = false;
                    inpNumNomina.disabled = false;

                    // Deshabilitar y limpiar alternativa NO seleccionada
                    inpRutFact.value = '';
                    inpNomFact.value = '';
                    inpFecFact.value = '';
                    inpNumTransfFact.value = '';
                    inpNumNominaFact.value = '';
                    inpRutFact.disabled = true;
                    inpNomFact.disabled = true;
                    inpFecFact.disabled = true;
                    inpNumTransfFact.disabled = true;
                    inpNumNominaFact.disabled = true;
                } else {
                    bloqueFactoringSi.style.display = 'none';
                    bloqueFactoringNo.style.display = 'none';

                    inpRutFact.value = '';
                    inpNomFact.value = '';
                    inpFecFact.value = '';
                    inpNumTransfFact.value = '';
                    inpNumNominaFact.value = '';
                    inpFecBanco.value = '';
                    inpObsBanco.value = '';
                    inpNumTransf.value = '';
                    inpNumNomina.value = '';

                    inpRutFact.disabled = true;
                    inpNomFact.disabled = true;
                    inpFecFact.disabled = true;
                    inpNumTransfFact.disabled = true;
                    inpNumNominaFact.disabled = true;
                    inpFecBanco.disabled = true;
                    inpObsBanco.disabled = true;
                    inpNumTransf.disabled = true;
                    inpNumNomina.disabled = true;
                }
            }

            if (selectFactoring) {
                selectFactoring.addEventListener('change', function () {
                    actualizarCamposFactoring(this.value);
                });
            }

            function cerrarModalPago() {
                $('#modalPagarFactura').modal('hide');
            }
            document.getElementById('btnCancelarPagoDefinitivo').addEventListener('click', cerrarModalPago);
            document.getElementById('btnCerrarXPago').addEventListener('click', cerrarModalPago);

            document.getElementById('btnGuardarPagoDefinitivo').addEventListener('click', function () {
                var idPago = document.getElementById('pagIdPago').value;
                var fechaPagoFactura = document.getElementById('pagFechaPagoFactura').value;
                var factoring = selectFactoring.value;
                var alertaPag = document.getElementById('alertaErrorPago');

                if (!fechaPagoFactura) {
                    alertaPag.textContent = 'Debe ingresar la Fecha de pago de factura.';
                    alertaPag.style.display = 'block';
                    return;
                }
                if (factoring !== 'SI' && factoring !== 'NO') {
                    alertaPag.textContent = 'Debe seleccionar si aplica Factoring (SI / NO).';
                    alertaPag.style.display = 'block';
                    return;
                }

                var payload = {
                    _token: csrfToken,
                    fecha_pago_factura: fechaPagoFactura,
                    factoring: factoring
                };

                if (factoring === 'SI') {
                    payload.rut_factoring = inpRutFact.value.trim();
                    payload.nombre_factoring = inpNomFact.value.trim();
                    payload.fecha_factoring = inpFecFact.value;
                    payload.numero_transferencia = inpNumTransfFact.value.trim();
                    payload.numero_nomina = inpNumNominaFact.value.trim();

                    if (!payload.rut_factoring || !payload.nombre_factoring || !payload.fecha_factoring) {
                        alertaPag.textContent = 'Debe completar RUT, Nombre y Fecha de Factoring.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    if (!payload.numero_transferencia) {
                        alertaPag.textContent = 'Debe ingresar el N° de Transferencia.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    if (!payload.numero_nomina) {
                        alertaPag.textContent = 'Debe ingresar el N° de Nómina.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                } else {
                    payload.fecha_pago_banco = inpFecBanco.value;
                    payload.observaciones = inpObsBanco.value.trim();
                    payload.numero_transferencia = inpNumTransf.value.trim();
                    payload.numero_nomina = inpNumNomina.value.trim();
                }

                if (factoring === 'NO') {
                    if (!payload.fecha_pago_banco) {
                        alertaPag.textContent = 'Debe ingresar la Fecha de pago banco.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    if (!payload.numero_transferencia) {
                        alertaPag.textContent = 'Debe ingresar el N° de Transferencia.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    if (!payload.numero_nomina) {
                        alertaPag.textContent = 'Debe ingresar el N° de Nómina.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                }

                var btn = this;

                // ── Modalidad PAGO MASIVO ──
                if (modoPagoMasivo) {
                    if (factoring === 'SI' && (!payload.rut_factoring || !payload.nombre_factoring || !payload.fecha_factoring)) {
                        alertaPag.textContent = 'Debe completar RUT, Nombre y Fecha de Factoring.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    if (factoring === 'NO' && !payload.fecha_pago_banco) {
                        alertaPag.textContent = 'Debe ingresar la Fecha de pago banco.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    if (!facturasPagoMasivo.length) {
                        alertaPag.textContent = 'No hay facturas seleccionadas para el pago masivo.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    alertaPag.style.display = 'none';

                    var cantidad = facturasPagoMasivo.length;
                    var totalSel = facturasPagoMasivo.reduce(function (acc, f) { return acc + Number(f.monto_factura_raw || 0); }, 0);
                    payload.ids_pago = facturasPagoMasivo.map(function (f) { return f.id_pago; });
                    payload.id_oficio = idOficioActivo;

                    var ejecutarPagoMasivo = function () {
                        btn.disabled = true;
                        fetch(urlBaseAccion + '/pagar-masivo' + queryFiltrosActivos, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify(payload)
                        })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            btn.disabled = false;
                            if (!data || !data.ok) {
                                alertaPag.textContent = (data && data.message) ? data.message : 'Error al registrar el pago masivo.';
                                alertaPag.style.display = 'block';
                                return;
                            }
                            cerrarModalPago();
                            configurarModalPago(false);
                            renderizarModalOficio(data); // refresca tabla, estados, montos y limpia checkboxes
                            var msg = 'Operación realizada correctamente. Se registró el pago de ' +
                                (data.masivo ? data.masivo.cantidad : cantidad) + ' factura(s) por un monto total de ' +
                                (data.masivo ? data.masivo.total_format : formatearPesos(totalSel)) + '.';
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'success', title: 'Pago masivo registrado', text: msg });
                            } else {
                                alert(msg);
                            }
                        })
                        .catch(function () {
                            btn.disabled = false;
                            alertaPag.textContent = 'Error de conexión al guardar el pago masivo. Ningún pago fue confirmado; recargue para verificar.';
                            alertaPag.style.display = 'block';
                        });
                    };

                    if (typeof Swal === 'undefined') {
                        if (confirm('¿Confirma el registro de pago de las ' + cantidad + ' facturas seleccionadas? Monto total: ' + formatearPesos(totalSel) + ' – Factoring: ' + factoring)) {
                            ejecutarPagoMasivo();
                        }
                        return;
                    }

                    Swal.fire({
                        icon: 'question',
                        title: '¿Confirma el registro de pago de las ' + cantidad + ' facturas seleccionadas?',
                        html: '<div class="text-left" style="font-size: 15px;">' +
                              '<div><strong>Cantidad de facturas:</strong> ' + cantidad + '</div>' +
                              '<div><strong>Monto total seleccionado:</strong> <span class="text-success font-weight-bold">' + formatearPesos(totalSel) + '</span></div>' +
                              '<div><strong>Modalidad de pago:</strong> Factoring ' + factoring + '</div>' +
                              '</div>',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        confirmButtonText: 'Sí, registrar pago',
                        cancelButtonText: 'Cancelar'
                    }).then(function (res) {
                        if (res.isConfirmed) ejecutarPagoMasivo();
                        // Si cancela: se mantiene el formulario y la selección intactos
                    });
                    return;
                }

                // ── Modalidad PAGO INDIVIDUAL (sin cambios) ──
                btn.disabled = true;

                fetch(urlBaseAccion + '/' + idPago + '/pagar' + queryFiltrosActivos, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(payload)
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    btn.disabled = false;
                    if (!data || !data.ok) {
                        alertaPag.textContent = (data && data.message) ? data.message : 'Error al registrar el pago.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    cerrarModalPago();
                    renderizarModalOficio(data);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Pago registrado correctamente',
                            text: 'La factura ha quedado en estado PAGADO con su respaldo financiero e historial.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    alertaPag.textContent = 'Error de conexión al guardar el pago.';
                    alertaPag.style.display = 'block';
                });
            });

            // ── Mostrar Modal de Historial de Seguimiento ──
            function mostrarModalHistorial(factura) {
                document.getElementById('histNumFactura').textContent = factura.numero_factura + ' (ID #' + factura.id_pago + ')';
                var contPago = document.getElementById('histContenedorPago');
                var detTexto = document.getElementById('histDetallePagoTexto');

                if (factura.pago_finanza) {
                    var pf = factura.pago_finanza;
                    var info = '<strong>Fecha Pago Factura:</strong> ' + escaparHtml(pf.fecha_pago_factura) +
                               ' | <strong>Factoring:</strong> ' + escaparHtml(pf.factoring);
                    if (pf.factoring === 'SI') {
                        info += ' | <strong>RUT Factoring:</strong> ' + escaparHtml(pf.rut_factoring) +
                                ' | <strong>Nombre Factoring:</strong> ' + escaparHtml(pf.nombre_factoring) +
                                ' | <strong>Fecha Factoring:</strong> ' + escaparHtml(pf.fecha_factoring) +
                                ' | <strong>N° Transferencia:</strong> ' + escaparHtml(pf.numero_transferencia || '-') +
                                ' | <strong>N° Nómina:</strong> ' + escaparHtml(pf.numero_nomina || '-');
                    } else {
                        info += ' | <strong>Fecha Pago Banco:</strong> ' + escaparHtml(pf.fecha_pago_banco) +
                                ' | <strong>N° Transferencia:</strong> ' + escaparHtml(pf.numero_transferencia || '-') +
                                ' | <strong>N° Nómina:</strong> ' + escaparHtml(pf.numero_nomina || '-') +
                                ' | <strong>Observaciones:</strong> ' + escaparHtml(pf.observaciones);
                    }
                    info += ' | <strong>Registrado por:</strong> ' + escaparHtml(pf.usuario_pago);
                    detTexto.innerHTML = info;
                    contPago.style.display = 'block';
                } else {
                    contPago.style.display = 'none';
                }

                var tbodyHist = document.getElementById('tbodyHistorialFactura');
                if (!factura.historial || factura.historial.length === 0) {
                    tbodyHist.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Sin movimientos históricos registrados aún.</td></tr>';
                } else {
                    var html = '';
                    factura.historial.forEach(function (h) {
                        var detalleMotivo = '';
                        if (h.motivo) {
                            detalleMotivo += '<div><strong>Motivo:</strong> ' + escaparHtml(h.motivo) + '</div>';
                        }
                        if (h.observaciones) {
                            detalleMotivo += '<div>' + escaparHtml(h.observaciones) + '</div>';
                        }
                        if (!detalleMotivo) detalleMotivo = '-';

                        html +=
                            '<tr>' +
                                '<td class="text-center align-middle" style="white-space: nowrap;">' + escaparHtml(h.fecha_movimiento) + '</td>' +
                                '<td class="text-center align-middle"><span class="badge badge-secondary">' + escaparHtml(h.estado_anterior) + '</span></td>' +
                                '<td class="text-center align-middle"><span class="badge badge-info">' + escaparHtml(h.estado_nuevo) + '</span></td>' +
                                '<td class="align-middle">' + detalleMotivo + '</td>' +
                                '<td class="text-center align-middle">' + escaparHtml(h.usuario) + '</td>' +
                                '<td class="text-center align-middle"><span class="badge badge-primary">' + escaparHtml(h.perfil_usuario || 'Sin perfil') + '</span></td>' +
                            '</tr>';
                    });
                    tbodyHist.innerHTML = html;
                }

                $('#modalHistorialFactura').modal('show');
            }
        });
    </script>
@endsection
