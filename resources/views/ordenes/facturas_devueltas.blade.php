@extends('layouts.admin')

@section('content')
<div class="container-fluid pt-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0 font-weight-bold text-dark">
                <i class="fas fa-undo-alt text-danger mr-2"></i>Gestión de Facturas Devueltas
            </h4>
            <small class="text-muted">
                Facturas devueltas por el Departamento de Finanzas pendientes de corrección, reemplazo y reenvío a revisión.
            </small>
        </div>
        <div>
            <a href="{{ route('ordenes.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-list mr-1"></i> Listado de O/C
            </a>
        </div>
    </div>

    {{-- Filtros de búsqueda --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white py-2">
            <h6 class="mb-0 font-weight-bold text-primary">
                <i class="fas fa-filter mr-1"></i> Filtros de Búsqueda
            </h6>
        </div>
        <div class="card-body py-3">
            <form method="GET" action="{{ route('ordenes.facturas_devueltas') }}" id="formFiltrosDevueltas">
                <div class="row">
                    @if($esGlobal)
                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Departamento</label>
                        <select name="departamento_id" class="form-control form-control-sm">
                            <option value="">-- Todos --</option>
                            @foreach($departamentos as $depto)
                                <option value="{{ $depto->id }}" {{ request('departamento_id') == $depto->id ? 'selected' : '' }}>
                                    {{ $depto->detalle }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">N° Oficio</label>
                        <input type="text" name="numero_oficio" class="form-control form-control-sm"
                               value="{{ request('numero_oficio') }}" placeholder="Ej: 105">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">N° O. de Compra</label>
                        <input type="text" name="orden_compra" class="form-control form-control-sm"
                               value="{{ request('orden_compra') }}" placeholder="Ej: 3439-90-AG26">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">N° Factura</label>
                        <input type="text" name="numero_factura" class="form-control form-control-sm"
                               value="{{ request('numero_factura') }}" placeholder="Ej: 1234">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">RUT o Razón Social</label>
                        <input type="text" name="proveedor" class="form-control form-control-sm"
                               value="{{ request('proveedor') }}" placeholder="RUT o nombre...">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label class="small font-weight-bold mb-1">Estado Actual</label>
                        <select name="estado_finanzas" class="form-control form-control-sm">
                            <option value="">-- Todos --</option>
                            @foreach($estadosDisponibles as $clave => $etiqueta)
                                <option value="{{ $clave }}" {{ request('estado_finanzas') == $clave ? 'selected' : '' }}>
                                    {{ $etiqueta }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-2">
                    <button type="submit" class="btn btn-info btn-sm mr-2">
                        <i class="fas fa-search mr-1"></i> Filtrar
                    </button>
                    <a href="{{ route('ordenes.facturas_devueltas') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-sync-alt mr-1"></i> Limpiar Filtros
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabla principal --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 font-weight-bold text-dark">
                <i class="fas fa-table mr-1 text-primary"></i> Listado de Facturas Devueltas Pendientes de Gestión
            </h6>
            <span class="badge badge-info px-2 py-1">
                Total: {{ $facturasDevueltas->total() }} factura(s)
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0 align-middle" id="tablaFacturasDevueltas" style="font-size: 0.85rem;">
                    <thead style="background-color: #1c3d5a; color: #ffffff;">
                        <tr class="text-center">
                            <th style="vertical-align: middle;">1. Departamento</th>
                            <th style="vertical-align: middle;">2. N° Oficio</th>
                            <th style="vertical-align: middle;">3. N° O. de Compra</th>
                            <th style="vertical-align: middle;">4. N° Factura</th>
                            <th style="vertical-align: middle;">5. Razón Social</th>
                            <th style="vertical-align: middle;">6. RUT Proveedor</th>
                            <th style="vertical-align: middle;">7. Fecha Factura</th>
                            <th style="vertical-align: middle;">8. Factura Anulada (SI/NO)</th>
                            <th style="vertical-align: middle;">9. Monto Factura</th>
                            <th style="vertical-align: middle;">10. Motivo Devolución</th>
                            <th style="vertical-align: middle;">11. Estado Actual</th>
                            <th style="vertical-align: middle;">12. Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($facturasDevueltas as $factura)
                            @php
                                $deptoNombre = optional(optional($factura->pac)->departamento)->detalle ?? 'Sin Depto.';
                                $numeroOc = optional($factura->orden)->numero ?? 'N/A';
                                $fechaFacturaFmt = $factura->fecha_factura ? \Carbon\Carbon::parse($factura->fecha_factura)->format('d-m-Y') : '—';
                                $esAnulada = (bool) $factura->factura_anulada;
                            @endphp
                            <tr id="fila-devuelta-{{ $factura->id_pago }}">
                                <td class="align-middle">{{ $deptoNombre }}</td>
                                <td class="align-middle text-center font-weight-bold">{{ $factura->numero_oficio ?? '—' }}</td>
                                <td class="align-middle text-center">
                                    @if($factura->id_orden_compra)
                                        <a href="{{ route('ordenes.edit', $factura->id_orden_compra) }}" class="font-weight-bold text-primary" title="Ir a la Orden de Compra">
                                            {{ $numeroOc }}
                                        </a>
                                    @else
                                        {{ $numeroOc }}
                                    @endif
                                </td>
                                <td class="align-middle text-center font-weight-bold">{{ $factura->numero_factura }}</td>
                                <td class="align-middle">{{ $factura->razon_social }}</td>
                                <td class="align-middle text-center text-nowrap">{{ $factura->rut_proveedor }}</td>
                                <td class="align-middle text-center text-nowrap">{{ $fechaFacturaFmt }}</td>
                                <td class="align-middle text-center">
                                    @if($esAnulada)
                                        <span class="badge badge-danger px-2 py-1">SI</span>
                                    @else
                                        <span class="badge badge-secondary px-2 py-1">NO</span>
                                    @endif
                                </td>
                                <td class="align-middle text-right font-weight-bold text-nowrap">
                                    $ {{ number_format((float) $factura->monto_factura, 0, ',', '.') }}
                                </td>
                                <td class="align-middle" style="max-width: 240px; white-space: normal;">
                                    {{ $factura->motivo_devolucion ?: 'Sin observaciones registradas' }}
                                </td>
                                <td class="align-middle text-center">
                                    <span class="badge badge-danger px-2 py-1">
                                        {{ $factura->estado_finanzas_label }}
                                    </span>
                                </td>
                                <td class="align-middle text-center text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm {{ $esAnulada ? 'btn-warning text-dark' : 'btn-primary' }} font-weight-bold btn-gestionar-factura"
                                            data-id-pago="{{ $factura->id_pago }}"
                                            data-anulada="{{ $esAnulada ? '1' : '0' }}">
                                        <i class="fas {{ $esAnulada ? 'fa-file-medical' : 'fa-edit' }} mr-1"></i>
                                        GESTIONAR FACTURA
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center py-4 text-muted">
                                    <i class="fas fa-check-circle text-success fa-2x mb-2 d-block"></i>
                                    No existen facturas devueltas pendientes de gestión con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($facturasDevueltas->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
            <small class="text-muted">
                Mostrando {{ $facturasDevueltas->firstItem() }} al {{ $facturasDevueltas->lastItem() }} de {{ $facturasDevueltas->total() }} registros
            </small>
            <div>
                {{ $facturasDevueltas->links('pagination::bootstrap-4') }}
            </div>
        </div>
        @endif
    </div>
</div>

{{-- MODAL 1: ANTECEDENTES PARA PAGO DEPARTAMENTO L.8. (Cuando Factura Anulada = NO) --}}
<div class="modal fade" id="modalGestionarDevuelta" tabindex="-1" role="dialog" aria-labelledby="modalGestionarDevueltaLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #1c3d5a; color: #fff;">
                <h5 class="modal-title font-weight-bold" id="modalGestionarDevueltaLabel">
                    <i class="fas fa-file-invoice-dollar mr-2"></i>Antecedentes para pago Departamento L.8.
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="gd_id_pago">
                <input type="hidden" id="gd_monto_oc_raw">
                <input type="hidden" id="gd_suma_otras_vigentes_raw">

                <div class="alert alert-danger py-2 mb-3" id="gd_alerta_motivo" style="font-size: 0.88rem;">
                    <strong><i class="fas fa-exclamation-triangle mr-1"></i> Motivo de devolución:</strong>
                    <span id="gd_motivo_texto"></span>
                </div>

                {{-- Resumen financiero de la O/C --}}
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="border rounded p-2 bg-light text-center">
                            <small class="text-muted d-block">Monto Total O/C</small>
                            <strong class="text-dark" id="gd_resumen_monto_oc">$ 0</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-2 bg-light text-center">
                            <small class="text-muted d-block">Otras Facturas Vigentes</small>
                            <strong class="text-primary" id="gd_resumen_otras">$ 0</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-2 bg-light text-center">
                            <small class="text-muted d-block">Saldo Disponible Máximo</small>
                            <strong class="text-success" id="gd_resumen_disponible">$ 0</strong>
                        </div>
                    </div>
                </div>

                {{-- Sección 1: Oficio y Orden de Compra (Solo lectura para mantener vínculo) --}}
                <div class="card mb-3">
                    <div class="card-header bg-light py-1 font-weight-bold small text-uppercase text-secondary">
                        Antecedentes del Oficio y Orden de Compra (Solo lectura)
                    </div>
                    <div class="card-body py-2">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label class="small font-weight-bold mb-1">N° Orden de Compra</label>
                                <input type="text" id="gd_numero_oc" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="small font-weight-bold mb-1">N° Oficio</label>
                                <input type="text" id="gd_numero_oficio" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="small font-weight-bold mb-1">Fecha Oficio</label>
                                <input type="date" id="gd_fecha_oficio" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="small font-weight-bold mb-1">Tipo Documento</label>
                                <input type="text" id="gd_tipo_documento_nombre" class="form-control form-control-sm bg-light" readonly>
                                <input type="hidden" id="gd_tipo_documento_id">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-1">
                                <label class="small font-weight-bold mb-1">RUT Proveedor</label>
                                <input type="text" id="gd_rut_proveedor" class="form-control form-control-sm bg-light" readonly>
                            </div>
                            <div class="col-md-8 mb-1">
                                <label class="small font-weight-bold mb-1">Razón Social</label>
                                <input type="text" id="gd_razon_social" class="form-control form-control-sm bg-light" readonly>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Sección 2: Datos editables de la factura --}}
                <div class="card mb-3 border-primary">
                    <div class="card-header bg-primary text-white py-1 font-weight-bold small text-uppercase">
                        Corrección de Antecedentes de la Factura
                    </div>
                    <div class="card-body py-2">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold mb-1">N° Oficio <span class="text-danger">*</span></label>
                                <input type="text" id="gd_edit_numero_oficio" class="form-control form-control-sm" maxlength="100" required>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold mb-1">Fecha Oficio <span class="text-danger">*</span></label>
                                <input type="date" id="gd_edit_fecha_oficio" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">N° Factura <span class="text-danger">*</span></label>
                                <input type="text" id="gd_numero_factura" class="form-control form-control-sm" maxlength="100" required>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">Fecha Factura <span class="text-danger">*</span></label>
                                <input type="date" id="gd_fecha_factura" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">Monto Factura ($) <span class="text-danger">*</span></label>
                                <input type="text" id="gd_monto_factura" class="form-control form-control-sm text-right font-weight-bold" required>
                                <small id="gd_error_monto" class="text-danger d-none font-weight-bold"></small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tabla: Facturas registradas en esta Orden de Compra (SOLO la factura seleccionada) --}}
                <h6 class="font-weight-bold text-dark small text-uppercase mb-2">
                    <i class="fas fa-list-alt mr-1 text-primary"></i> Facturas registradas en esta Orden de Compra
                </h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0" style="font-size: 0.82rem;">
                        <thead class="bg-dark text-white text-center">
                            <tr>
                                <th>ID</th>
                                <th>N° Oficio</th>
                                <th>N° Factura</th>
                                <th>Fecha Factura</th>
                                <th>RUT Proveedor</th>
                                <th>Razón Social</th>
                                <th>Monto Factura</th>
                                <th>Factura Anulada (SI/NO)</th>
                                <th>Estado Actual</th>
                            </tr>
                        </thead>
                        <tbody id="gd_tabla_factura_unica">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-success font-weight-bold" id="btnGuardarGestionDevuelta">
                    <i class="fas fa-save mr-1"></i> Guardar
                </button>
                <button type="button" class="btn btn-warning text-dark font-weight-bold" id="btnLimpiarGestionDevuelta">
                    <i class="fas fa-eraser mr-1"></i> Limpiar
                </button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i> Cancelar
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 2: REGISTRAR NUEVA FACTURA DE REEMPLAZO (Cuando Factura Anulada = SI) --}}
<div class="modal fade" id="modalReemplazarAnulada" tabindex="-1" role="dialog" aria-labelledby="modalReemplazarAnuladaLabel" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title font-weight-bold" id="modalReemplazarAnuladaLabel">
                    <i class="fas fa-file-medical mr-2"></i>REGISTRAR NUEVA FACTURA DE REEMPLAZO
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ra_id_pago_original">
                <input type="hidden" id="ra_diferencia_disponible_raw">

                <div class="alert alert-info py-2 mb-3" style="font-size: 0.86rem;">
                    <i class="fas fa-info-circle mr-1"></i>
                    La factura original fue marcada como <strong>Factura Anulada = SI</strong>. Al guardar, se reemplazará este registro por la nueva factura en estado <strong>Pendiente de Revisión</strong> (sin duplicar filas en la Orden de Compra), conservando los datos de la factura anulada en el historial de seguimiento.
                </div>

                {{-- Datos de referencia de la factura anulada (Solo lectura) --}}
                <div class="card mb-3 bg-light">
                    <div class="card-header py-1 font-weight-bold small text-uppercase text-secondary">
                        Antecedentes de la Factura Anulada (Referencia)
                    </div>
                    <div class="card-body py-2">
                        <div class="row small">
                            <div class="col-md-3 mb-1">
                                <strong>O/C:</strong> <span id="ra_ref_oc"></span>
                            </div>
                            <div class="col-md-3 mb-1">
                                <strong>N° Oficio:</strong> <span id="ra_ref_oficio"></span>
                            </div>
                            <div class="col-md-3 mb-1">
                                <strong>Factura Anulada N°:</strong> <span id="ra_ref_num_factura" class="text-danger font-weight-bold"></span>
                            </div>
                            <div class="col-md-3 mb-1">
                                <strong>Monto Anulado:</strong> <span id="ra_ref_monto"></span>
                            </div>
                            <div class="col-md-12 mt-1">
                                <strong>Motivo Devolución:</strong> <span id="ra_ref_motivo" class="text-danger"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Resumen de saldo disponible --}}
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="border rounded p-2 bg-light text-center">
                            <small class="text-muted d-block">Monto Total O/C</small>
                            <strong id="ra_resumen_monto_oc">$ 0</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-2 bg-light text-center">
                            <small class="text-muted d-block">Facturas Vigentes Actuales</small>
                            <strong class="text-primary" id="ra_resumen_vigentes">$ 0</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-2 bg-light text-center">
                            <small class="text-muted d-block">Diferencia Disponible O/C</small>
                            <strong class="text-success" id="ra_resumen_disponible">$ 0</strong>
                        </div>
                    </div>
                </div>

                {{-- Formulario de la nueva factura --}}
                <div class="card border-warning">
                    <div class="card-header bg-warning text-dark py-1 font-weight-bold small text-uppercase">
                        Datos de la Nueva Factura de Reemplazo
                    </div>
                    <div class="card-body py-3">
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">N° Oficio <span class="text-danger">*</span></label>
                                <input type="text" id="ra_numero_oficio" class="form-control form-control-sm" maxlength="100" required>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">Fecha Oficio <span class="text-danger">*</span></label>
                                <input type="date" id="ra_fecha_oficio" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">Tipo Documento <span class="text-danger">*</span></label>
                                <select id="ra_tipo_documento_id" class="form-control form-control-sm" required>
                                    @foreach(\App\Models\PagoFactura::TIPOS_DOCUMENTO as $tipoId => $tipoNombre)
                                        <option value="{{ $tipoId }}">{{ $tipoNombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">RUT Proveedor <span class="text-danger">*</span></label>
                                <input type="text" id="ra_rut_proveedor" class="form-control form-control-sm" maxlength="20" required>
                            </div>
                            <div class="col-md-8 mb-2">
                                <label class="small font-weight-bold mb-1">Razón Social <span class="text-danger">*</span></label>
                                <input type="text" id="ra_razon_social" class="form-control form-control-sm" maxlength="255" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">N° Nueva Factura <span class="text-danger">*</span></label>
                                <input type="text" id="ra_numero_factura" class="form-control form-control-sm" maxlength="100" required>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">Fecha Nueva Factura <span class="text-danger">*</span></label>
                                <input type="date" id="ra_fecha_factura" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">Monto Nueva Factura ($) <span class="text-danger">*</span></label>
                                <input type="text" id="ra_monto_factura" class="form-control form-control-sm text-right font-weight-bold" required>
                                <small id="ra_error_monto" class="text-danger d-none font-weight-bold"></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-success font-weight-bold" id="btnGuardarReemplazoAnulada">
                    <i class="fas fa-save mr-1"></i> Guardar Nueva Factura
                </button>
                <button type="button" class="btn btn-warning text-dark font-weight-bold" id="btnLimpiarReemplazoAnulada">
                    <i class="fas fa-eraser mr-1"></i> Limpiar
                </button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i> Cancelar
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script @cspNonce>
(function () {
    const csrfToken = '{{ csrf_token() }}';
    const baseDetalleUrl = '{{ url("ordenes/facturas-devueltas") }}';
    const baseActualizarUrl = '{{ url("ordenes/pago-factura") }}';

    let facturaActual = null;
    let resumenActual = null;

    function formatMiles(valor) {
        const num = parseInt(String(valor || '').replace(/\D/g, ''), 10);
        if (isNaN(num)) return '';
        return num.toLocaleString('es-CL');
    }

    function parseMonto(valor) {
        const clean = String(valor || '').replace(/\D/g, '');
        return clean ? parseInt(clean, 10) : 0;
    }

    function formatMoneda(valor) {
        const num = Math.round(Number(valor) || 0);
        return '$ ' + num.toLocaleString('es-CL');
    }

    function escapeHtml(text) {
        return String(text || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Formateo automático de montos en tiempo real
    $('#gd_monto_factura, #ra_monto_factura').on('input', function () {
        const pos = this.selectionStart;
        const origLen = this.value.length;
        const formatted = formatMiles(this.value);
        this.value = formatted;
        const diff = formatted.length - origLen;
        if (this.setSelectionRange) {
            this.setSelectionRange(Math.max(0, pos + diff), Math.max(0, pos + diff));
        }
        if (this.id === 'gd_monto_factura') validarMontoEdicion();
        if (this.id === 'ra_monto_factura') validarMontoReemplazo();
    });

    function validarMontoEdicion() {
        if (!resumenActual) return true;
        const monto = parseMonto($('#gd_monto_factura').val());
        const montoOc = Number(resumenActual.monto_oc || 0);
        const otrasVigentes = Number(resumenActual.suma_otras_vigentes || 0);
        const maxPermitido = Math.max(0, montoOc - otrasVigentes);
        const $err = $('#gd_error_monto');

        if (monto <= 0) {
            $err.text('El monto debe ser mayor a $ 0.').removeClass('d-none');
            return false;
        }
        if (monto > maxPermitido) {
            $err.text('Supera el saldo disponible de la O/C (' + formatMoneda(maxPermitido) + ').').removeClass('d-none');
            return false;
        }
        $err.addClass('d-none').text('');
        return true;
    }

    function validarMontoReemplazo() {
        if (!resumenActual) return true;
        const monto = parseMonto($('#ra_monto_factura').val());
        const disponible = Math.max(0, Number(resumenActual.diferencia_disponible || 0));
        const $err = $('#ra_error_monto');

        if (monto <= 0) {
            $err.text('El monto debe ser mayor a $ 0.').removeClass('d-none');
            return false;
        }
        if (monto > disponible) {
            $err.text('Supera la diferencia disponible de la O/C (' + formatMoneda(disponible) + ').').removeClass('d-none');
            return false;
        }
        $err.addClass('d-none').text('');
        return true;
    }

    // Click en botón GESTIONAR FACTURA
    $(document).on('click', '.btn-gestionar-factura', function () {
        const idPago = $(this).data('id-pago');
        if (!idPago) return;

        Swal.fire({
            title: 'Cargando antecedentes...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        $.getJSON(baseDetalleUrl + '/' + idPago)
            .done(function (resp) {
                Swal.close();
                if (!resp || !resp.ok) {
                    Swal.fire('Error', (resp && resp.message) || 'No se pudo cargar la factura.', 'error');
                    return;
                }

                facturaActual = resp.factura;
                resumenActual = resp.resumen_oc;

                if (facturaActual.factura_anulada) {
                    abrirModalReemplazo(facturaActual, resumenActual);
                } else {
                    abrirModalEdicion(facturaActual, resumenActual);
                }
            })
            .fail(function (xhr) {
                Swal.close();
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Error al obtener los datos de la factura.';
                Swal.fire('Error', msg, 'error');
            });
    });

    function abrirModalEdicion(f, r) {
        $('#gd_id_pago').val(f.id_pago);
        $('#gd_monto_oc_raw').val(r.monto_oc);
        $('#gd_suma_otras_vigentes_raw').val(r.suma_otras_vigentes);

        $('#gd_motivo_texto').text(f.motivo_devolucion || 'Sin observaciones registradas');

        const disponible = Math.max(0, Number(r.monto_oc || 0) - Number(r.suma_otras_vigentes || 0));
        $('#gd_resumen_monto_oc').text(formatMoneda(r.monto_oc));
        $('#gd_resumen_otras').text(formatMoneda(r.suma_otras_vigentes));
        $('#gd_resumen_disponible').text(formatMoneda(disponible));

        $('#gd_numero_oc').val(f.numero_orden_compra || '');
        $('#gd_numero_oficio').val(f.numero_oficio || '');
        $('#gd_fecha_oficio').val(f.fecha_oficio_ymd || '');
        $('#gd_tipo_documento_nombre').val(f.tipo_documento_nombre || 'Factura');
        $('#gd_tipo_documento_id').val(f.tipo_documento_id || 1);
        $('#gd_rut_proveedor').val(f.rut_proveedor || '');
        $('#gd_razon_social').val(f.razon_social || '');

        $('#gd_edit_numero_oficio').val(f.numero_oficio || '');
        $('#gd_edit_fecha_oficio').val(f.fecha_oficio_ymd || '');
        $('#gd_numero_factura').val(f.numero_factura || '');
        $('#gd_fecha_factura').val(f.fecha_factura_ymd || '');
        $('#gd_monto_factura').val(formatMiles(Math.round(Number(f.monto_raw || 0))));
        $('#gd_error_monto').addClass('d-none').text('');

        // Tabla con SOLO la factura seleccionada
        const filaHtml =
            '<tr>' +
                '<td class="text-center">' + escapeHtml(f.id_pago) + '</td>' +
                '<td class="text-center">' + escapeHtml(f.numero_oficio || '—') + '</td>' +
                '<td class="text-center font-weight-bold">' + escapeHtml(f.numero_factura) + '</td>' +
                '<td class="text-center">' + escapeHtml(f.fecha_factura_format || '—') + '</td>' +
                '<td class="text-center">' + escapeHtml(f.rut_proveedor) + '</td>' +
                '<td>' + escapeHtml(f.razon_social) + '</td>' +
                '<td class="text-right font-weight-bold">$ ' + escapeHtml(f.monto_format) + '</td>' +
                '<td class="text-center"><span class="badge badge-secondary">NO</span></td>' +
                '<td class="text-center"><span class="badge badge-danger">' + escapeHtml(f.estado_label) + '</span></td>' +
            '</tr>';
        $('#gd_tabla_factura_unica').html(filaHtml);

        $('#modalGestionarDevuelta').modal('show');
    }

    function abrirModalReemplazo(f, r) {
        $('#ra_id_pago_original').val(f.id_pago);
        $('#ra_diferencia_disponible_raw').val(r.diferencia_disponible);

        $('#ra_ref_oc').text(f.numero_orden_compra || 'N/A');
        $('#ra_ref_oficio').text(f.numero_oficio || '—');
        $('#ra_ref_num_factura').text(f.numero_factura || '—');
        $('#ra_ref_monto').text('$ ' + (f.monto_format || '0'));
        $('#ra_ref_motivo').text(f.motivo_devolucion || 'Sin observaciones registradas');

        $('#ra_resumen_monto_oc').text(formatMoneda(r.monto_oc));
        $('#ra_resumen_vigentes').text(formatMoneda(r.suma_vigentes));
        $('#ra_resumen_disponible').text(formatMoneda(r.diferencia_disponible));

        // Pre-llenar oficio y proveedor original para comodidad, editables si cambió
        $('#ra_numero_oficio').val(f.numero_oficio || '');
        $('#ra_fecha_oficio').val(f.fecha_oficio_ymd || '');
        $('#ra_tipo_documento_id').val(f.tipo_documento_id || 1);
        $('#ra_rut_proveedor').val(f.rut_proveedor || '');
        $('#ra_razon_social').val(f.razon_social || '');
        $('#ra_numero_factura').val('');
        $('#ra_fecha_factura').val('');
        $('#ra_monto_factura').val('');
        $('#ra_error_monto').addClass('d-none').text('');

        $('#modalReemplazarAnulada').modal('show');
    }

    // Botón Limpiar (Modal 1 - Edición)
    $('#btnLimpiarGestionDevuelta').on('click', function () {
        $('#gd_edit_numero_oficio').val('');
        $('#gd_edit_fecha_oficio').val('');
        $('#gd_numero_factura').val('');
        $('#gd_fecha_factura').val('');
        $('#gd_monto_factura').val('');
        $('#gd_error_monto').addClass('d-none').text('');
    });

    // Botón Limpiar (Modal 2 - Reemplazo)
    $('#btnLimpiarReemplazoAnulada').on('click', function () {
        $('#ra_numero_oficio').val('');
        $('#ra_fecha_oficio').val('');
        $('#ra_tipo_documento_id').val('1');
        $('#ra_numero_factura').val('');
        $('#ra_fecha_factura').val('');
        $('#ra_monto_factura').val('');
        $('#ra_error_monto').addClass('d-none').text('');
    });

    // Guardar edición de factura NO anulada
    $('#btnGuardarGestionDevuelta').on('click', function () {
        const idPago = $('#gd_id_pago').val();
        const numeroOficio = $.trim($('#gd_edit_numero_oficio').val());
        const fechaOficio = $('#gd_edit_fecha_oficio').val();
        const numeroFactura = $.trim($('#gd_numero_factura').val());
        const fechaFactura = $('#gd_fecha_factura').val();
        const montoFactura = parseMonto($('#gd_monto_factura').val());

        if (!numeroOficio || !fechaOficio || !numeroFactura || !fechaFactura || montoFactura <= 0) {
            Swal.fire('Campos requeridos', 'Debe completar N° Oficio, Fecha Oficio, N° Factura, Fecha Factura y un Monto válido.', 'warning');
            return;
        }
        if (!validarMontoEdicion()) {
            Swal.fire('Monto inválido', $('#gd_error_monto').text(), 'warning');
            return;
        }

        Swal.fire({
            title: '¿Guardar y reenviar a Finanzas?',
            text: 'La factura pasará a estado "Pendiente de Revisión" para el Departamento de Finanzas.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, guardar y reenviar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            Swal.fire({
                title: 'Guardando cambios...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.ajax({
                url: baseActualizarUrl + '/' + idPago,
                method: 'PUT',
                data: {
                    _token: csrfToken,
                    monto_oc: $('#gd_monto_oc_raw').val(),
                    numero_oficio: numeroOficio,
                    fecha_oficio: fechaOficio,
                    tipo_documento_id: $('#gd_tipo_documento_id').val(),
                    rut_proveedor: $('#gd_rut_proveedor').val(),
                    razon_social: $('#gd_razon_social').val(),
                    numero_factura: numeroFactura,
                    fecha_factura: fechaFactura,
                    monto_factura: montoFactura
                }
            }).done(function (resp) {
                $('#modalGestionarDevuelta').modal('hide');
                Swal.fire({
                    title: 'Factura actualizada',
                    text: 'Los antecedentes fueron corregidos y la factura fue reenviada a Pendiente de Revisión.',
                    icon: 'success'
                }).then(() => {
                    window.location.reload();
                });
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo actualizar la factura.';
                Swal.fire('Error', msg, 'error');
            });
        });
    });

    // Guardar nueva factura de reemplazo (para Factura Anulada = SI)
    $('#btnGuardarReemplazoAnulada').on('click', function () {
        const idOriginal = $('#ra_id_pago_original').val();
        const numeroOficio = $.trim($('#ra_numero_oficio').val());
        const fechaOficio = $('#ra_fecha_oficio').val();
        const tipoDocumentoId = $('#ra_tipo_documento_id').val();
        const rutProveedor = $.trim($('#ra_rut_proveedor').val());
        const razonSocial = $.trim($('#ra_razon_social').val());
        const numeroFactura = $.trim($('#ra_numero_factura').val());
        const fechaFactura = $('#ra_fecha_factura').val();
        const montoFactura = parseMonto($('#ra_monto_factura').val());

        if (!numeroOficio || !fechaOficio || !tipoDocumentoId || !rutProveedor || !razonSocial || !numeroFactura || !fechaFactura || montoFactura <= 0) {
            Swal.fire('Campos requeridos', 'Debe completar todos los datos obligatorios del oficio y de la nueva factura.', 'warning');
            return;
        }
        if (!validarMontoReemplazo()) {
            Swal.fire('Monto inválido', $('#ra_error_monto').text(), 'warning');
            return;
        }

        Swal.fire({
            title: '¿Reemplazar factura anulada?',
            text: 'La factura se actualizará con los nuevos antecedentes en estado "Pendiente de Revisión" (sin duplicar filas), conservando el registro de la factura anulada en el historial de seguimiento.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, guardar nueva factura',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            Swal.fire({
                title: 'Registrando nueva factura...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.ajax({
                url: baseDetalleUrl + '/' + idOriginal + '/reemplazar',
                method: 'POST',
                data: {
                    _token: csrfToken,
                    numero_oficio: numeroOficio,
                    fecha_oficio: fechaOficio,
                    tipo_documento_id: tipoDocumentoId,
                    rut_proveedor: rutProveedor,
                    razon_social: razonSocial,
                    numero_factura: numeroFactura,
                    fecha_factura: fechaFactura,
                    monto_factura: montoFactura
                }
            }).done(function (resp) {
                $('#modalReemplazarAnulada').modal('hide');
                Swal.fire({
                    title: 'Nueva factura registrada',
                    text: 'Se registró la nueva factura N° ' + numeroFactura + ' en estado Pendiente de Revisión.',
                    icon: 'success'
                }).then(() => {
                    window.location.reload();
                });
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo registrar la nueva factura.';
                Swal.fire('Error', msg, 'error');
            });
        });
    });
})();
</script>
@endpush
