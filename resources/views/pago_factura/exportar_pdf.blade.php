@extends('layouts.admin')

@section('content')
<div class="container-fluid px-3 pt-2 pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0 font-weight-bold text-dark">
                <i class="bi bi-file-earmark-pdf-fill text-danger mr-2"></i>Historial de Exportaciones PDF – Facturas a Pago
            </h4>
            <small class="text-muted">
                Registro histórico y respaldo descargable de los reportes PDF emitidos por los usuarios.
            </small>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('pago_factura.buscar_rut') }}" class="btn btn-warning btn-sm font-weight-bold mr-1">
                <i class="bi bi-search mr-1"></i> Gestión por RUT Proveedor
            </a>
            <a href="{{ route('pago_factura.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list mr-1"></i> Listado de Facturas
            </a>
        </div>
    </div>

    {{-- Filtros de búsqueda --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white py-2">
            <h6 class="mb-0 font-weight-bold text-primary">
                <i class="bi bi-funnel mr-1"></i> Filtros de Consulta
            </h6>
        </div>
        <div class="card-body py-3">
            <form method="GET" action="{{ route('pago_factura.exportar_pdf') }}">
                <div class="row">
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Folio</label>
                        <input type="text" name="folio" class="form-control form-control-sm"
                               value="{{ request('folio') }}" placeholder="Ej: EXP-20261130">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Usuario</label>
                        <select name="user_id" class="form-control form-control-sm">
                            <option value="">-- Todos --</option>
                            @foreach($usuarios as $u)
                                <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">RUT Proveedor</label>
                        <input type="text" name="rut_filtro" class="form-control form-control-sm"
                               value="{{ request('rut_filtro') }}" placeholder="Ej: 76489854-1">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Estado Filtrado</label>
                        <select name="estado_filtro" class="form-control form-control-sm">
                            <option value="">-- Todos --</option>
                            @foreach($estadosFiltro as $codEst => $nomEst)
                                <option value="{{ $codEst }}" {{ request('estado_filtro') === $codEst ? 'selected' : '' }}>
                                    {{ $nomEst }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Fecha Desde</label>
                        <input type="date" name="fecha_desde" class="form-control form-control-sm"
                               value="{{ request('fecha_desde') }}">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Fecha Hasta</label>
                        <input type="date" name="fecha_hasta" class="form-control form-control-sm"
                               value="{{ request('fecha_hasta') }}">
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-2">
                    <button type="submit" class="btn btn-info btn-sm mr-2 font-weight-bold">
                        <i class="bi bi-search mr-1"></i> Filtrar
                    </button>
                    <a href="{{ route('pago_factura.exportar_pdf') }}" class="btn btn-secondary btn-sm">
                        <i class="bi bi-arrow-counterclockwise mr-1"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabla de exportaciones registradas --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 font-weight-bold text-dark">
                <i class="bi bi-table mr-1 text-danger"></i> Exportaciones PDF Registradas
            </h6>
            <span class="badge badge-info px-2 py-1">
                Total: {{ $exportaciones->total() }} registro(s)
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped table-sm mb-0" style="font-size: 13px;">
                    <thead style="background-color: #34495e; color: #ffffff;" class="text-center">
                        <tr>
                            <th class="align-middle">Folio</th>
                            <th class="align-middle">Fecha y Hora Exportación</th>
                            <th class="align-middle">Usuario</th>
                            <th class="align-middle">RUT Filtrado</th>
                            <th class="align-middle">Estado Filtrado</th>
                            <th class="align-middle">Cant. Facturas</th>
                            <th class="align-middle">Monto Total</th>
                            <th class="align-middle">IP</th>
                            <th class="align-middle" style="min-width: 170px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($exportaciones as $exp)
                            @php
                                $estadoDesc = $exp->estado_filtro
                                    ? ($estadosFiltro[$exp->estado_filtro] ?? $exp->estado_filtro)
                                    : 'Todos los Estados';
                            @endphp
                            <tr>
                                <td class="align-middle text-center font-weight-bold text-primary" style="font-size: 12px;">
                                    {{ $exp->folio }}
                                </td>
                                <td class="align-middle text-center text-nowrap">
                                    {{ $exp->created_at ? $exp->created_at->format('d-m-Y H:i:s') : '-' }}
                                </td>
                                <td class="align-middle font-weight-bold">
                                    {{ $exp->usuario?->name ?? $exp->usuario_nombre }}
                                </td>
                                <td class="align-middle text-center text-nowrap">
                                    {{ $exp->rut_filtro ?: 'Todos' }}
                                </td>
                                <td class="align-middle text-center">
                                    <span class="badge badge-secondary px-2 py-1">{{ $estadoDesc }}</span>
                                </td>
                                <td class="align-middle text-center font-weight-bold">
                                    {{ $exp->total_facturas }}
                                </td>
                                <td class="align-middle text-right font-weight-bold text-nowrap">
                                    $ {{ number_format((float) $exp->monto_total, 0, ',', '.') }}
                                </td>
                                <td class="align-middle text-center small text-muted">
                                    {{ $exp->ip ?: '-' }}
                                </td>
                                <td class="align-middle text-center text-nowrap">
                                    <a href="{{ route('pago_factura.exportar_pdf.descargar', $exp->id) }}"
                                       target="_blank"
                                       class="btn btn-xs btn-outline-primary mr-1"
                                       title="Ver PDF en nueva pestaña">
                                        <i class="bi bi-eye mr-1"></i> Ver
                                    </a>
                                    <a href="{{ route('pago_factura.exportar_pdf.descargar', [$exp->id, 'download' => 1]) }}"
                                       class="btn btn-xs btn-danger font-weight-bold"
                                       title="Descargar copia exacta del PDF">
                                        <i class="bi bi-download mr-1"></i> Descargar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-info-circle mr-1"></i> No se encontraron exportaciones PDF registradas con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($exportaciones->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
            <small class="text-muted">
                Mostrando {{ $exportaciones->firstItem() }} al {{ $exportaciones->lastItem() }} de {{ $exportaciones->total() }} registros
            </small>
            <div>
                {{ $exportaciones->links('pagination::bootstrap-4') }}
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
