@extends('layouts.admin')

@section('content')
<div class="container-fluid px-3 pt-2 pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0 font-weight-bold text-dark">
                <i class="bi bi-search-heart text-primary mr-2"></i>Consulta y Seguimiento de Órdenes de Compra y Facturas
            </h4>
            <small class="text-muted">
                Vista consolidada de antecedentes de adquisición y estado vigente de cada factura (una fila por factura, solo consulta).
            </small>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('ordenes.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list mr-1"></i> Listado de O/C
            </a>
        </div>
    </div>

    {{-- Formulario de Búsqueda y Filtros --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white py-2">
            <h6 class="mb-0 font-weight-bold text-primary">
                <i class="bi bi-funnel mr-1"></i> Filtros de Búsqueda
            </h6>
        </div>
        <div class="card-body py-3">
            <form method="GET" action="{{ route('ordenes.consulta_seguimiento') }}" id="formFiltrosConsultaSeguimiento">
                <div class="row">
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">1. Año</label>
                        <select name="anio" class="form-control form-control-sm">
                            <option value="">-- Todos --</option>
                            @foreach($aniosDisponibles as $anio)
                                <option value="{{ $anio }}" {{ (string) request('anio') === (string) $anio ? 'selected' : '' }}>
                                    {{ $anio }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">2. Departamento</label>
                        <select name="departamento_id" class="form-control form-control-sm" {{ !$esGlobal ? 'disabled' : '' }}>
                            @if($esGlobal)
                                <option value="">-- Todos --</option>
                            @endif
                            @foreach($departamentos as $depto)
                                <option value="{{ $depto->id }}" {{ (!$esGlobal || (string) request('departamento_id') === (string) $depto->id) ? 'selected' : '' }}>
                                    {{ $depto->detalle }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">3. ID Licitación</label>
                        <input type="text" name="licitacion" class="form-control form-control-sm"
                               value="{{ request('licitacion') }}" placeholder="Ej: 3439-37-RL26">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">4. ID Orden de Compra</label>
                        <input type="text" name="orden_compra" class="form-control form-control-sm"
                               value="{{ request('orden_compra') }}" placeholder="Ej: 3439-159-SE26">
                    </div>

                    <div class="col-md-4 mb-2">
                        <label class="small font-weight-bold mb-1">5. Especie</label>
                        <input type="text" name="especie" class="form-control form-control-sm"
                               value="{{ request('especie') }}" placeholder="Descripción de la especie...">
                    </div>
                </div>

                <div class="row mt-1">
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">6. RUT Proveedor</label>
                        <input type="text" name="rut_proveedor" class="form-control form-control-sm"
                               value="{{ request('rut_proveedor') }}" placeholder="Ej: 76489854-1">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">7. Número Factura</label>
                        <input type="text" name="numero_factura" class="form-control form-control-sm"
                               value="{{ request('numero_factura') }}" placeholder="Ej: 1234">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">8. Tipo Documento</label>
                        <select name="tipo_documento_id" class="form-control form-control-sm">
                            <option value="">-- Todos --</option>
                            @foreach($tiposDocumento as $idTipo => $nombreTipo)
                                <option value="{{ $idTipo }}" {{ (string) request('tipo_documento_id') === (string) $idTipo ? 'selected' : '' }}>
                                    {{ $nombreTipo }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-2">
                        <label class="small font-weight-bold mb-1">9. Estado de la Factura</label>
                        <select name="estado_finanzas" class="form-control form-control-sm">
                            <option value="">-- Todos los Estados --</option>
                            @foreach($estadosDisponibles as $codEst => $nomEst)
                                <option value="{{ $codEst }}" {{ request('estado_finanzas') === $codEst ? 'selected' : '' }}>
                                    {{ $nomEst }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-2 d-flex align-items-end justify-content-end">
                        <button type="submit" class="btn btn-info btn-sm font-weight-bold mr-2">
                            <i class="bi bi-search mr-1"></i> FILTRAR
                        </button>
                        <a href="{{ route('ordenes.consulta_seguimiento') }}" class="btn btn-secondary btn-sm font-weight-bold">
                            <i class="bi bi-arrow-counterclockwise mr-1"></i> LIMPIAR FILTROS
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Listado Consolidado de Resultados (Una fila por factura) --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0 font-weight-bold text-dark">
                <i class="bi bi-table mr-1 text-primary"></i> Resultados Consolidados (Órdenes de Compra y Facturas)
            </h6>
            <span class="badge badge-info px-2 py-1">
                Total: {{ $registros->total() }} factura(s)
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped table-sm mb-0" style="font-size: 13px;">
                    <thead style="background-color: #1c3d5a; color: #ffffff;" class="text-center">
                        <tr>
                            <th class="align-middle">1. Año</th>
                            <th class="align-middle">2. Especie</th>
                            <th class="align-middle">3. N° Licitación</th>
                            <th class="align-middle">4. Modalidad de Compra</th>
                            <th class="align-middle">5. N° Orden de Compra</th>
                            <th class="align-middle">6. Monto de Compra</th>
                            <th class="align-middle">7. RUT Proveedor</th>
                            <th class="align-middle">8. N° de Factura</th>
                            <th class="align-middle">9. Monto Factura</th>
                            <th class="align-middle">10. Estado de la Factura</th>
                            <th class="align-middle">11. Fecha Última Gestión</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registros as $factura)
                            @php
                                $orden = $factura->orden;
                                $licitacion = $orden?->licitacion ?? $factura->licitacion;
                                $pac = $orden?->pac ?? $factura->pac;

                                $fechaRefOrden = $orden?->fecha_seguimiento ?? $orden?->created_at;
                                $anioOrden = $fechaRefOrden ? \Carbon\Carbon::parse($fechaRefOrden)->format('Y') : ($pac?->year ?? '—');

                                $especieDetalle = $pac?->especie?->detalle ?? '—';
                                $numLicitacion = $licitacion?->numero ?? 'S/L';
                                $modalidadCompra = $licitacion?->modalidad ?? 'Sin modalidad';
                                $numOrdenCompra = $orden?->numero ?? (string) $factura->id_orden_compra;
                                $montoCompra = $orden ? (float) str_replace(['.', ','], ['', ''], (string) $orden->monto) : 0.0;

                                $estadoCod = $factura->estado_finanzas ?: \App\Models\PagoFactura::ESTADO_PENDIENTE;
                                $estadoLabel = $estadosDisponibles[$estadoCod] ?? $estadoCod;

                                $badgeClass = 'badge-warning text-dark';
                                if ($estadoCod === \App\Models\PagoFactura::ESTADO_REVISADO) {
                                    $badgeClass = 'badge-primary';
                                } elseif ($estadoCod === \App\Models\PagoFactura::ESTADO_REVISADO_OBS) {
                                    $badgeClass = 'badge-info';
                                } elseif (
                                    $estadoCod === \App\Models\PagoFactura::ESTADO_DEVUELTO ||
                                    $estadoCod === \App\Models\PagoFactura::ESTADO_DEVUELTO_RIESGOS
                                ) {
                                    $badgeClass = 'badge-danger';
                                } elseif ($estadoCod === \App\Models\PagoFactura::ESTADO_PAGO_RECHAZADO) {
                                    $badgeClass = 'badge-dark';
                                } elseif ($estadoCod === \App\Models\PagoFactura::ESTADO_PAGADO) {
                                    $badgeClass = 'badge-success';
                                }

                                // Fecha de última gestión desde seguimiento_facturas (último movimiento efectivo)
                                $ultimoSeguimiento = $factura->seguimientos->first();
                                $fechaUltimaGestion = $ultimoSeguimiento?->fecha_movimiento ?? $factura->fecha_ultima_gestion;
                                $fechaUltimaFmt = $fechaUltimaGestion
                                    ? \Carbon\Carbon::parse($fechaUltimaGestion)->format('d-m-Y H:i')
                                    : 'Sin movimientos';
                            @endphp
                            <tr>
                                <td class="align-middle text-center font-weight-bold">{{ $anioOrden }}</td>
                                <td class="align-middle">{{ $especieDetalle }}</td>
                                <td class="align-middle text-center font-weight-bold text-nowrap">{{ $numLicitacion }}</td>
                                <td class="align-middle text-center">{{ $modalidadCompra }}</td>
                                <td class="align-middle text-center text-nowrap font-weight-bold">
                                    @if($orden)
                                        @can('MODIFICAR ORDEN DE COMPRA')
                                            <a href="{{ route('ordenes.edit', $orden->id) }}" class="text-primary" title="Ir a Orden de Compra">
                                                {{ $numOrdenCompra }}
                                            </a>
                                        @else
                                            {{ $numOrdenCompra }}
                                        @endcan
                                    @else
                                        {{ $numOrdenCompra }}
                                    @endif
                                </td>
                                <td class="align-middle text-right font-weight-bold text-nowrap">
                                    $ {{ number_format($montoCompra, 0, ',', '.') }}
                                </td>
                                <td class="align-middle text-center text-nowrap">{{ $factura->rut_proveedor }}</td>
                                <td class="align-middle text-center font-weight-bold">{{ $factura->numero_factura }}</td>
                                <td class="align-middle text-right font-weight-bold text-nowrap">
                                    $ {{ number_format((float) $factura->monto_factura, 0, ',', '.') }}
                                </td>
                                <td class="align-middle text-center">
                                    <span class="badge {{ $badgeClass }} px-2 py-1" style="font-size: 12px;">
                                        {{ $estadoLabel }}
                                    </span>
                                    @if($factura->factura_anulada)
                                        <span class="badge badge-danger px-2 py-1 ml-1" style="font-size: 11px;">Anulada</span>
                                    @endif
                                </td>
                                <td class="align-middle text-center text-nowrap small">
                                    {{ $fechaUltimaFmt }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-4 text-muted">
                                    <i class="bi bi-info-circle mr-1"></i> No se encontraron registros que coincidan con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($registros->hasPages())
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center py-2">
            <small class="text-muted">
                Mostrando {{ $registros->firstItem() }} al {{ $registros->lastItem() }} de {{ $registros->total() }} factura(s)
            </small>
            <div>
                {{ $registros->links('pagination::bootstrap-4') }}
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
