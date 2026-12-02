@extends('layouts.admin')

@section('content')
    @php
        $user = auth()->user();
        $estadosPermitidos = \App\Http\Controllers\PagoFacturaController::estadosPermitidosParaUsuario($user);
        $puedeEditarFechaDevolucion = $user && ($user->can('EDITAR FECHA DEVOLUCION FACTURA') || $user->hasAnyRole(['ADMINISTRADOR', 'JEFE FINANZAS']));
        $puedeRegistrarPago = in_array(\App\Models\PagoFactura::ESTADO_PAGADO, $estadosPermitidos, true);
    @endphp

    <div class="container-fluid px-3 pt-2 pb-4">
        <div class="card shadow-sm border">
            {{-- Encabezado superior amarillo oscuro (mismo tono que "Pendiente de Revisión") --}}
            <div class="card-header d-flex justify-content-between align-items-center" style="background-color: #d39e00; color: #212529;">
                <h5 class="mb-0 font-weight-bold">
                    <i class="bi bi-clipboard2-check mr-2"></i>GESTIÓN DE FACTURAS – DEPARTAMENTO DE FINANZAS
                </h5>
                <a href="{{ route('pago_factura.index') }}" class="btn btn-sm btn-dark font-weight-bold">
                    <i class="bi bi-arrow-left mr-1"></i> Volver al Listado
                </a>
            </div>

            <div class="card-body">
                {{-- Nuevo encabezado: Buscador por RUT del Proveedor --}}
                <div class="card bg-light border mb-3">
                    <div class="card-body py-2 px-3">
                        <div class="row align-items-center text-sm">
                            <div class="col-md-9 mb-2 mb-md-0">
                                <div class="form-row align-items-end">
                                    <div class="col-xl-2 col-lg-3 col-md-6 mb-2 mb-xl-0">
                                        <label for="inputBuscarRut" class="text-muted d-block small font-weight-bold mb-1">
                                            RUT del Proveedor
                                        </label>
                                        <input type="text"
                                               id="inputBuscarRut"
                                               class="form-control form-control-sm"
                                               placeholder="Ingrese RUT del proveedor"
                                               maxlength="15"
                                               autocomplete="off">
                                    </div>
                                    <div class="col-xl-3 col-lg-3 col-md-6 mb-2 mb-xl-0">
                                        <label for="selectEstadoFiltroRut" class="text-muted d-block small font-weight-bold mb-1">
                                            Estado de las Facturas
                                        </label>
                                        <select id="selectEstadoFiltroRut" class="form-control form-control-sm">
                                            <option value="">-- Todos los Estados --</option>
                                            @foreach (\App\Models\PagoFactura::ESTADOS_FINANZAS as $codEst => $nomEst)
                                                <option value="{{ $codEst }}">{{ $nomEst }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-xl-2 col-lg-3 col-md-6 mb-2 mb-xl-0">
                                        <label for="inputFechaDesde" class="text-muted d-block small font-weight-bold mb-1">
                                            Fecha desde
                                        </label>
                                        <input type="date"
                                               id="inputFechaDesde"
                                               class="form-control form-control-sm">
                                    </div>
                                    <div class="col-xl-2 col-lg-3 col-md-6 mb-2 mb-xl-0">
                                        <label for="inputFechaHasta" class="text-muted d-block small font-weight-bold mb-1">
                                            Fecha hasta
                                        </label>
                                        <input type="date"
                                               id="inputFechaHasta"
                                               class="form-control form-control-sm">
                                    </div>
                                    <div class="col-xl-3 col-lg-12 mb-2 mb-xl-0 d-flex align-items-center flex-wrap">
                                        <button type="button"
                                                id="btnFiltrarRut"
                                                class="btn btn-sm btn-primary font-weight-bold text-nowrap mr-1 mb-1 mb-xl-0">
                                            <i class="bi bi-search mr-1"></i> Filtrar
                                        </button>
                                        <button type="button"
                                                id="btnLimpiarFiltrosRut"
                                                class="btn btn-sm btn-secondary text-nowrap mr-1 mb-1 mb-xl-0"
                                                title="Limpiar filtros">
                                            <i class="bi bi-eraser mr-1"></i> Limpiar
                                        </button>
                                        <button type="button"
                                                id="btnExportarPdfRut"
                                                class="btn btn-sm btn-danger font-weight-bold text-nowrap mb-1 mb-xl-0"
                                                title="Exportar listado a PDF horizontal">
                                            <i class="bi bi-file-earmark-pdf mr-1"></i> Exportar a pdf
                                        </button>
                                    </div>
                                </div>
                                <small id="alertaRutInvalido" class="text-danger font-weight-bold d-none mt-1"></small>
                            </div>
                            <div class="col-md-3 text-md-right">
                                <span class="text-muted d-block small font-weight-bold">Cantidad Total de Facturas / Monto:</span>
                                <div>
                                    <span class="badge badge-dark mr-1" id="cabTotalFacturas" style="font-size: 13px;">0 factura(s)</span>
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

                {{-- Leyenda de Estados (idéntica al modal original) --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                    <div class="mb-1 mb-md-0">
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

                {{-- Tabla de Facturas (mismas 11 columnas y estructura que el modal original) --}}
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
                                                <input type="checkbox" id="chkTodasFacturasPago" class="align-middle mr-1" style="width: 15px; height: 15px; cursor: pointer;" disabled>
                                                Seleccionar todas (<span id="contadorFacturasSeleccionadas">0</span>)
                                            </label>
                                        </div>
                                    @endif
                                </th>
                            </tr>
                        </thead>
                        <tbody id="tbodyFacturasOficio">
                            <tr>
                                <td colspan="11" class="text-center py-4 text-muted">
                                    <i class="bi bi-hourglass-split mr-1"></i> Cargando facturas ingresadas...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Paginador (20 facturas por página) --}}
                <div id="contenedorPaginacionRut" class="d-flex flex-wrap justify-content-between align-items-center mt-3" style="display: none !important;">
                    <small id="infoPaginacionRut" class="text-muted mb-2 mb-md-0"></small>
                    <nav aria-label="Paginación de facturas">
                        <ul class="pagination pagination-sm mb-0" id="listaPaginasRut"></ul>
                    </nav>
                </div>
            </div>

            <div class="card-footer bg-light d-flex justify-content-end">
                @if ($puedeRegistrarPago)
                    <button type="button" class="btn btn-success font-weight-bold mr-2" id="btnPagarFacturasSeleccionadas" disabled>
                        <i class="bi bi-cash-stack mr-1"></i> PAGAR FACTURAS SELECCIONADAS (<span id="contadorBtnPagoMasivo">0</span>)
                    </button>
                @endif
                <a href="{{ route('pago_factura.index') }}" class="btn btn-secondary">
                    <i class="bi bi-x-circle mr-1"></i> Cerrar
                </a>
            </div>
        </div>
    </div>

    {{-- =================================================================================
         SUB-MODAL: "DEVOLVER ANTECEDENTES" (idéntico al modal original)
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
         MODAL CONSULTA SOLO LECTURA "Devolución Of. de Tesorería"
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
         SUB-MODAL: "REGISTRO DE PAGO DE FACTURA" (idéntico al modal original)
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
                                    <label class="font-weight-bold small mb-1">RUT Proveedor</label>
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

            var urlBuscarRut = '{{ route("pago_factura.rut.facturas") }}';
            var urlBaseAccion = '{{ url("pago_factura") }}';

            var rutFiltroActivo = '';
            var estadoFiltroActivo = '';
            var fechaDesdeActivo = '';
            var fechaHastaActivo = '';
            var paginaActual = 1;
            var facturasCacheOficio = {};
            var tbodyFacturasOficio = document.getElementById('tbodyFacturasOficio');
            var inputBuscarRut = document.getElementById('inputBuscarRut');
            var selectEstadoFiltroRut = document.getElementById('selectEstadoFiltroRut');
            var inputFechaDesde = document.getElementById('inputFechaDesde');
            var inputFechaHasta = document.getElementById('inputFechaHasta');
            var btnFiltrarRut = document.getElementById('btnFiltrarRut');
            var btnLimpiarFiltrosRut = document.getElementById('btnLimpiarFiltrosRut');
            var btnExportarPdfRut = document.getElementById('btnExportarPdfRut');
            var usuarioExportador = @json(auth()->user()->name ?? 'Sistema');
            var alertaRutInvalido = document.getElementById('alertaRutInvalido');
            var contenedorPaginacionRut = document.getElementById('contenedorPaginacionRut');
            var infoPaginacionRut = document.getElementById('infoPaginacionRut');
            var listaPaginasRut = document.getElementById('listaPaginasRut');

            function formatearRutInput(valor) {
                var limpio = String(valor || '').replace(/[^0-9kK]/g, '').toUpperCase();
                if (limpio.length < 2) return limpio;
                return limpio.slice(0, -1) + '-' + limpio.slice(-1);
            }

            function validarFormatoRut(rutNormalizado) {
                return /^[0-9]{7,9}-[0-9K]$/.test(rutNormalizado);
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

            function renderizarModalOficio(data) {
                if (!data || !data.ok) return;

                if (data.cabecera && data.cabecera.rut_normalizado) {
                    rutFiltroActivo = data.cabecera.rut_normalizado;
                }

                document.getElementById('cabTotalFacturas').textContent    = (data.cabecera.total_facturas || 0) + ' factura(s)';
                document.getElementById('cabMontoTotalOficio').textContent = data.cabecera.monto_total_format || '$ 0';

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

                facturasCacheOficio = {};
                var filasHtml = '';

                if (!data.facturas || data.facturas.length === 0) {
                    filasHtml = '<tr><td colspan="11" class="text-center text-muted py-4">' +
                        '<i class="bi bi-info-circle mr-1"></i> No se encontraron facturas registradas para el RUT <strong>' +
                        escaparHtml(rutFiltroActivo) + '</strong>.</td></tr>';
                } else {
                    data.facturas.forEach(function (f) {
                        facturasCacheOficio[f.id_pago] = f;
                        var est = f.estado_finanzas || 'PENDIENTE DE REVISION';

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
                actualizarSeleccionPagoMasivo();
                renderizarPaginacion(data.paginacion || null);
            }

            function renderizarPaginacion(pag) {
                if (!contenedorPaginacionRut || !infoPaginacionRut || !listaPaginasRut) return;
                if (!pag || pag.total === 0) {
                    contenedorPaginacionRut.style.setProperty('display', 'none', 'important');
                    infoPaginacionRut.textContent = '';
                    listaPaginasRut.innerHTML = '';
                    return;
                }

                paginaActual = pag.current_page || 1;
                contenedorPaginacionRut.style.removeProperty('display');
                infoPaginacionRut.textContent = 'Mostrando ' + pag.from + ' al ' + pag.to + ' de ' + pag.total + ' factura(s) (20 por página)';

                if (pag.last_page <= 1) {
                    listaPaginasRut.innerHTML = '';
                    return;
                }

                var htmlPag = '';
                var prevDisabled = (pag.current_page <= 1) ? ' disabled' : '';
                htmlPag += '<li class="page-item' + prevDisabled + '"><a class="page-link" href="#" data-page="' + (pag.current_page - 1) + '">&laquo;</a></li>';

                var inicio = Math.max(1, pag.current_page - 3);
                var fin = Math.min(pag.last_page, pag.current_page + 3);
                if (inicio > 1) {
                    htmlPag += '<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>';
                    if (inicio > 2) htmlPag += '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
                for (var p = inicio; p <= fin; p++) {
                    var active = (p === pag.current_page) ? ' active' : '';
                    htmlPag += '<li class="page-item' + active + '"><a class="page-link" href="#" data-page="' + p + '">' + p + '</a></li>';
                }
                if (fin < pag.last_page) {
                    if (fin < pag.last_page - 1) htmlPag += '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    htmlPag += '<li class="page-item"><a class="page-link" href="#" data-page="' + pag.last_page + '">' + pag.last_page + '</a></li>';
                }

                var nextDisabled = (pag.current_page >= pag.last_page) ? ' disabled' : '';
                htmlPag += '<li class="page-item' + nextDisabled + '"><a class="page-link" href="#" data-page="' + (pag.current_page + 1) + '">&raquo;</a></li>';

                listaPaginasRut.innerHTML = htmlPag;
            }

            if (listaPaginasRut) {
                listaPaginasRut.addEventListener('click', function (e) {
                    var link = e.target.closest('a.page-link');
                    if (!link) return;
                    e.preventDefault();
                    var li = link.closest('.page-item');
                    if (li && (li.classList.contains('disabled') || li.classList.contains('active'))) return;
                    var numPag = parseInt(link.getAttribute('data-page'), 10);
                    if (numPag > 0) {
                        cargarFacturasListado(numPag, false);
                    }
                });
            }

            // ── BÚSQUEDA Y CARGA PAGINADA (20 por página) ──
            function cargarFacturasListado(pagina, mostrarAlertaVacio) {
                var valorIngresado = inputBuscarRut ? inputBuscarRut.value.trim() : '';
                var rutNorm = '';

                if (alertaRutInvalido) {
                    alertaRutInvalido.classList.add('d-none');
                    alertaRutInvalido.textContent = '';
                }

                if (valorIngresado !== '') {
                    rutNorm = formatearRutInput(valorIngresado);
                    if (!validarFormatoRut(rutNorm)) {
                        var msgErr = 'Ingrese un RUT de proveedor válido con dígito verificador (Ej: 76123456-K o 76.123.456-K).';
                        if (alertaRutInvalido) {
                            alertaRutInvalido.textContent = msgErr;
                            alertaRutInvalido.classList.remove('d-none');
                        }
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('RUT inválido', msgErr, 'warning');
                        }
                        return;
                    }
                }

                var fDesde = inputFechaDesde ? inputFechaDesde.value : '';
                var fHasta = inputFechaHasta ? inputFechaHasta.value : '';
                if (fDesde && fHasta && fDesde > fHasta) {
                    var msgRango = 'La "Fecha desde" no puede ser posterior a la "Fecha hasta".';
                    if (alertaRutInvalido) {
                        alertaRutInvalido.textContent = msgRango;
                        alertaRutInvalido.classList.remove('d-none');
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Rango de fechas inválido', msgRango, 'warning');
                    }
                    return;
                }

                rutFiltroActivo = rutNorm;
                estadoFiltroActivo = selectEstadoFiltroRut ? selectEstadoFiltroRut.value : '';
                fechaDesdeActivo = fDesde;
                fechaHastaActivo = fHasta;
                paginaActual = pagina || 1;
                if (btnFiltrarRut) btnFiltrarRut.disabled = true;
                tbodyFacturasOficio.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-muted"><i class="bi bi-hourglass-split mr-1"></i> Cargando facturas...</td></tr>';

                var urlConsulta = urlBuscarRut + '?page=' + encodeURIComponent(paginaActual);
                if (rutFiltroActivo) {
                    urlConsulta += '&rut_proveedor=' + encodeURIComponent(rutFiltroActivo);
                }
                if (estadoFiltroActivo) {
                    urlConsulta += '&estado_finanzas=' + encodeURIComponent(estadoFiltroActivo);
                }
                if (fechaDesdeActivo) {
                    urlConsulta += '&fecha_desde=' + encodeURIComponent(fechaDesdeActivo);
                }
                if (fechaHastaActivo) {
                    urlConsulta += '&fecha_hasta=' + encodeURIComponent(fechaHastaActivo);
                }

                fetch(urlConsulta, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
                .then(function (resp) {
                    if (btnFiltrarRut) btnFiltrarRut.disabled = false;
                    var data = resp.body;
                    if (!data || !data.ok) {
                        var msg = (data && data.message) ? data.message : 'No se pudo consultar el listado de facturas.';
                        if (alertaRutInvalido) {
                            alertaRutInvalido.textContent = msg;
                            alertaRutInvalido.classList.remove('d-none');
                        }
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Atención', msg, 'warning');
                        }
                        tbodyFacturasOficio.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-danger">' + escaparHtml(msg) + '</td></tr>';
                        renderizarPaginacion(null);
                        return;
                    }

                    renderizarModalOficio(data);

                    if (mostrarAlertaVacio && (!data.facturas || data.facturas.length === 0)) {
                        if (typeof Swal !== 'undefined') {
                            var txtVacio = rutFiltroActivo
                                ? ('No se encontraron facturas asociadas al RUT ' + rutFiltroActivo + '.')
                                : 'No se encontraron facturas con los filtros seleccionados.';
                            Swal.fire('Sin resultados', txtVacio, 'info');
                        }
                    }
                })
                .catch(function () {
                    if (btnFiltrarRut) btnFiltrarRut.disabled = false;
                    tbodyFacturasOficio.innerHTML = '<tr><td colspan="11" class="text-center text-danger py-3">Error de conexión al consultar facturas.</td></tr>';
                });
            }

            if (btnFiltrarRut) {
                btnFiltrarRut.addEventListener('click', function () {
                    cargarFacturasListado(1, true);
                });
            }
            if (btnLimpiarFiltrosRut) {
                btnLimpiarFiltrosRut.addEventListener('click', function () {
                    if (inputBuscarRut) inputBuscarRut.value = '';
                    if (selectEstadoFiltroRut) selectEstadoFiltroRut.value = '';
                    if (inputFechaDesde) inputFechaDesde.value = '';
                    if (inputFechaHasta) inputFechaHasta.value = '';
                    if (alertaRutInvalido) {
                        alertaRutInvalido.classList.add('d-none');
                        alertaRutInvalido.textContent = '';
                    }
                    cargarFacturasListado(1, false);
                });
            }
            if (inputBuscarRut) {
                inputBuscarRut.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        cargarFacturasListado(1, true);
                    }
                });
            }
            if (selectEstadoFiltroRut) {
                selectEstadoFiltroRut.addEventListener('change', function () {
                    cargarFacturasListado(1, true);
                });
            }
            if (inputFechaDesde) {
                inputFechaDesde.addEventListener('change', function () {
                    cargarFacturasListado(1, true);
                });
            }
            if (inputFechaHasta) {
                inputFechaHasta.addEventListener('change', function () {
                    cargarFacturasListado(1, true);
                });
            }

            // Cargar todas las facturas (20 por página) al ingresar al formulario
            cargarFacturasListado(1, false);

            // ── EXPORTAR A PDF HORIZONTAL (sin ID Factura ni Acciones) ──
            if (btnExportarPdfRut) {
                btnExportarPdfRut.addEventListener('click', function () {
                    if (typeof pdfMake === 'undefined') {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Error', 'La librería de generación PDF (pdfMake) no está disponible.', 'error');
                        }
                        return;
                    }

                    var urlExport = urlBuscarRut + '?export_all=1';
                    if (rutFiltroActivo) {
                        urlExport += '&rut_proveedor=' + encodeURIComponent(rutFiltroActivo);
                    }
                    if (estadoFiltroActivo) {
                        urlExport += '&estado_finanzas=' + encodeURIComponent(estadoFiltroActivo);
                    }
                    if (fechaDesdeActivo) {
                        urlExport += '&fecha_desde=' + encodeURIComponent(fechaDesdeActivo);
                    }
                    if (fechaHastaActivo) {
                        urlExport += '&fecha_hasta=' + encodeURIComponent(fechaHastaActivo);
                    }

                    btnExportarPdfRut.disabled = true;
                    fetch(urlExport, { headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            btnExportarPdfRut.disabled = false;
                            if (!data || !data.ok) {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire('Atención', (data && data.message) ? data.message : 'No se pudo obtener el listado para PDF.', 'warning');
                                }
                                return;
                            }
                            if (!data.facturas || data.facturas.length === 0) {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire('Sin datos', 'No hay facturas para exportar a PDF con los filtros actuales.', 'info');
                                }
                                return;
                            }

                            var ahora = new Date();
                            var pad2 = function (n) { return (n < 10 ? '0' : '') + n; };
                            var fechaExportStr = pad2(ahora.getDate()) + '-' + pad2(ahora.getMonth() + 1) + '-' + ahora.getFullYear()
                                + ' ' + pad2(ahora.getHours()) + ':' + pad2(ahora.getMinutes()) + ':' + pad2(ahora.getSeconds());
                            var folioExportacion = (data.cabecera && data.cabecera.folio_exportacion)
                                ? String(data.cabecera.folio_exportacion)
                                : ('EXP-' + ahora.getFullYear() + pad2(ahora.getMonth() + 1) + pad2(ahora.getDate()) + '-' + pad2(ahora.getHours()) + pad2(ahora.getMinutes()) + pad2(ahora.getSeconds()));
                            var nombreArchivo = folioExportacion + '.pdf';

                            var cuerpoTabla = [
                                [
                                    { text: 'N°', style: 'tableHeader', alignment: 'center' },
                                    { text: 'N° Orden de Compra', style: 'tableHeader', alignment: 'center' },
                                    { text: 'N° Factura', style: 'tableHeader', alignment: 'center' },
                                    { text: 'RUT Proveedor', style: 'tableHeader', alignment: 'center' },
                                    { text: 'Razón Social', style: 'tableHeader', alignment: 'left' },
                                    { text: 'Fecha Factura', style: 'tableHeader', alignment: 'center' },
                                    { text: 'Monto Factura', style: 'tableHeader', alignment: 'right' },
                                    { text: 'Factura Anulada (SI/NO)', style: 'tableHeader', alignment: 'center' },
                                    { text: 'Estado Actual', style: 'tableHeader', alignment: 'center' },
                                    { text: 'Fecha Última Gestión', style: 'tableHeader', alignment: 'center' }
                                ]
                            ];

                            data.facturas.forEach(function (f, idx) {
                                var estLabel = f.estado_label || (catalogoEstados[f.estado_finanzas] || f.estado_finanzas || 'Pendiente de Revisión');
                                var ultGestion = (f.fecha_ultima_gestion || '-') + (f.usuario_ultima_gestion ? ('\n' + f.usuario_ultima_gestion) : '');
                                cuerpoTabla.push([
                                    { text: String(idx + 1), alignment: 'center', bold: true },
                                    { text: String(f.numero_orden_compra || '-'), alignment: 'center' },
                                    { text: String(f.numero_factura || '-'), alignment: 'center' },
                                    { text: String(f.rut_proveedor || '-'), alignment: 'center' },
                                    { text: String(f.razon_social || '-'), alignment: 'left' },
                                    { text: String(f.fecha_factura || '-'), alignment: 'center' },
                                    { text: String(f.monto_factura_format || '$ 0'), alignment: 'right', bold: true },
                                    { text: f.factura_anulada ? 'SI' : 'NO', alignment: 'center', bold: true, color: f.factura_anulada ? '#c0392b' : '#555555' },
                                    { text: String(estLabel), alignment: 'center' },
                                    { text: ultGestion, alignment: 'center', fontSize: 7.5 }
                                ]);
                            });

                            var estadoFiltroTexto = estadoFiltroActivo ? (catalogoEstados[estadoFiltroActivo] || estadoFiltroActivo) : 'Todos los Estados';
                            var rutFiltroTexto = rutFiltroActivo ? rutFiltroActivo : 'Todos';
                            var periodoTexto = (fechaDesdeActivo || fechaHastaActivo)
                                ? ((fechaDesdeActivo ? fechaDesdeActivo.split('-').reverse().join('-') : '...') + ' al ' + (fechaHastaActivo ? fechaHastaActivo.split('-').reverse().join('-') : '...'))
                                : 'Todo el período';

                            var docDefinition = {
                                pageSize: 'LETTER',
                                pageOrientation: 'landscape',
                                pageMargins: [24, 28, 24, 30],
                                content: [
                                    {
                                        text: 'Folio: ' + folioExportacion,
                                        fontSize: 12,
                                        bold: true,
                                        color: '#212529',
                                        margin: [0, 0, 0, 4]
                                    },
                                    {
                                        text: 'GESTIÓN DE FACTURAS – DEPARTAMENTO DE FINANZAS',
                                        style: 'titulo',
                                        margin: [0, 0, 0, 4]
                                    },
                                    {
                                        columns: [
                                            {
                                                text: [
                                                    { text: 'RUT Proveedor: ', bold: true }, rutFiltroTexto + '   |   ',
                                                    { text: 'Estado: ', bold: true }, estadoFiltroTexto + '   |   ',
                                                    { text: 'Últ. Gestión: ', bold: true }, periodoTexto
                                                ],
                                                fontSize: 9
                                            },
                                            {
                                                text: [
                                                    { text: 'Total Facturas: ', bold: true }, String(data.cabecera.total_facturas || 0) + '   |   ',
                                                    { text: 'Monto Total: ', bold: true }, String(data.cabecera.monto_total_format || '$ 0') + '   |   ',
                                                    { text: 'Pagado L.8.: ', bold: true }, String(data.cabecera.monto_pagado_format || '$ 0') + '   |   ',
                                                    { text: 'Por Pagar: ', bold: true }, String(data.cabecera.monto_por_pagar_format || '$ 0')
                                                ],
                                                alignment: 'right',
                                                fontSize: 9
                                            }
                                        ],
                                        margin: [0, 0, 0, 8]
                                    },
                                    {
                                        table: {
                                            headerRows: 1,
                                            widths: [24, 76, 52, 62, '*', 58, 65, 50, 90, 82],
                                            body: cuerpoTabla
                                        },
                                        layout: {
                                            fillColor: function (rowIndex) {
                                                if (rowIndex === 0) return '#34495e';
                                                return (rowIndex % 2 === 0) ? '#f8f9fa' : null;
                                            },
                                            hLineColor: function () { return '#dee2e6'; },
                                            vLineColor: function () { return '#dee2e6'; },
                                            paddingLeft: function () { return 4; },
                                            paddingRight: function () { return 4; },
                                            paddingTop: function () { return 4; },
                                            paddingBottom: function () { return 4; }
                                        },
                                        fontSize: 8
                                    },
                                    {
                                        columns: [
                                            {
                                                text: [
                                                    { text: 'Fecha de exportación a PDF: ', bold: true },
                                                    fechaExportStr
                                                ],
                                                fontSize: 8.5
                                            },
                                            {
                                                text: [
                                                    { text: 'Usuario: ', bold: true },
                                                    String(usuarioExportador || 'Sistema')
                                                ],
                                                alignment: 'right',
                                                fontSize: 8.5
                                            }
                                        ],
                                        margin: [0, 12, 0, 0]
                                    },
                                    {
                                        text: 'RECIBÍ CONFORME:',
                                        bold: true,
                                        fontSize: 9.5,
                                        margin: [0, 34, 0, 0]
                                    },
                                    {
                                        stack: [
                                            { text: 'Grado: ____________________________________________________', margin: [0, 0, 0, 10] },
                                            { text: 'Apellidos y Nombres: ______________________________________', margin: [0, 0, 0, 10] },
                                            { text: 'Fecha de recepción: _______________________________________', margin: [0, 0, 0, 10] },
                                            { text: 'Firma: ____________________________________________________', margin: [0, 0, 0, 0] }
                                        ],
                                        fontSize: 9,
                                        margin: [0, 22, 0, 0]
                                    }
                                ],
                                styles: {
                                    titulo: {
                                        fontSize: 13,
                                        bold: true,
                                        color: '#1f618d'
                                    },
                                    tableHeader: {
                                        bold: true,
                                        fontSize: 8,
                                        color: '#ffffff'
                                    }
                                }
                            };

                            var rutsUnicos = [];
                            data.facturas.forEach(function (f) {
                                var rNorm = formatearRutInput(f.rut_proveedor || '');
                                if (rNorm && rutsUnicos.indexOf(rNorm) === -1) {
                                    rutsUnicos.push(rNorm);
                                }
                            });

                            var pdfDocGenerator = pdfMake.createPdf(docDefinition);
                            pdfDocGenerator.getBase64(function (base64Pdf) {
                                fetch('{{ route("pago_factura.exportar_pdf.guardar") }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': csrfToken
                                    },
                                    body: JSON.stringify({
                                        _token: csrfToken,
                                        folio: folioExportacion,
                                        pdf_base64: base64Pdf,
                                        rut_filtro: rutFiltroActivo,
                                        ruts_incluidos: rutsUnicos.join(','),
                                        estado_filtro: estadoFiltroActivo,
                                        total_facturas: (data.cabecera && data.cabecera.total_facturas) ? data.cabecera.total_facturas : data.facturas.length,
                                        monto_total: (data.cabecera && typeof data.cabecera.monto_total_raw !== 'undefined') ? data.cabecera.monto_total_raw : 0
                                    })
                                })
                                .then(function (r) { return r.json(); })
                                .then(function (saveResp) {
                                    var archivoFinal = (saveResp && saveResp.ok && saveResp.folio) ? (saveResp.folio + '.pdf') : nombreArchivo;
                                    pdfDocGenerator.download(archivoFinal);
                                })
                                .catch(function () {
                                    pdfDocGenerator.download(nombreArchivo);
                                });
                            });
                        })
                        .catch(function () {
                            btnExportarPdfRut.disabled = false;
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('Error', 'Error de conexión al generar el PDF.', 'error');
                            }
                        });
                });
            }

            // ── PAGO MASIVO: checkbox por factura y control de selección ──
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
                    document.getElementById('pagMasivoOficio').value = rutFiltroActivo || 'Múltiples proveedores';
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

            var motivoCorreccionPago = '';

            if ($.fn.modal && $.fn.modal.Constructor && $.fn.modal.Constructor.prototype) {
                $.fn.modal.Constructor.prototype._enforceFocus = function () {};
                $.fn.modal.Constructor.prototype.enforceFocus = function () {};
            }

            // Eventos dentro de la tabla de facturas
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
                    if (nuevoEstado === 'REVISADO SIN OBSERVACIONES' || nuevoEstado === 'PENDIENTE DE REVISION' || nuevoEstado === 'PAGO RECHAZADO') {
                        select.disabled = true;
                        fetch(urlBaseAccion + '/' + idPago + '/revisar', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                _token: csrfToken,
                                estado_finanzas: nuevoEstado,
                                motivo_correccion: motivoCorreccionPago,
                                modo_rut: 1,
                                rut_filtro: rutFiltroActivo,
                                estado_filtro: estadoFiltroActivo,
                                fecha_desde: fechaDesdeActivo,
                                fecha_hasta: fechaHastaActivo,
                                page: paginaActual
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

                    if (nuevoEstado === 'DEVUELTO ANTECEDENTES' || nuevoEstado === 'DEVUELTO OFICINA RIESGOS' || nuevoEstado === 'REVISADO CON OBSERVACIONES') {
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

            // ── Lógica Sub-Modal: DEVOLVER ANTECEDENTES ──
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
                fetch(urlBaseAccion + '/' + idPago + endpointDev, {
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
                        factura_anulada: facturaAnulada,
                        modo_rut: 1,
                        rut_filtro: rutFiltroActivo,
                        estado_filtro: estadoFiltroActivo,
                        fecha_desde: fechaDesdeActivo,
                        fecha_hasta: fechaHastaActivo,
                        page: paginaActual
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

            // ── Lógica Sub-Modal: REGISTRO DE PAGO DE FACTURA ──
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
                    factoring: factoring,
                    modo_rut: 1,
                    rut_filtro: rutFiltroActivo,
                    estado_filtro: estadoFiltroActivo,
                    fecha_desde: fechaDesdeActivo,
                    fecha_hasta: fechaHastaActivo,
                    page: paginaActual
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

                if (modoPagoMasivo) {
                    if (!facturasPagoMasivo.length) {
                        alertaPag.textContent = 'No hay facturas seleccionadas para el pago masivo.';
                        alertaPag.style.display = 'block';
                        return;
                    }
                    alertaPag.style.display = 'none';

                    var cantidad = facturasPagoMasivo.length;
                    var totalSel = facturasPagoMasivo.reduce(function (acc, f) { return acc + Number(f.monto_factura_raw || 0); }, 0);
                    payload.ids_pago = facturasPagoMasivo.map(function (f) { return f.id_pago; });

                    var ejecutarPagoMasivo = function () {
                        btn.disabled = true;
                        fetch(urlBaseAccion + '/pagar-masivo', {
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
                            renderizarModalOficio(data);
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
                    });
                    return;
                }

                btn.disabled = true;

                fetch(urlBaseAccion + '/' + idPago + '/pagar', {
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
