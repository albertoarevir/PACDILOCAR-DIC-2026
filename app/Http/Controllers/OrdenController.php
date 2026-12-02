<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Departamento;
use App\Models\Modalidad;
use App\Models\Pac;
use App\Models\PagoFactura;
use App\Models\SeguimientoFactura;
use App\Models\Tipocompra;
use Illuminate\Http\Request;
use App\Models\EstadoCompra;
use App\Models\EstadoLicitacion;
use App\Models\Orden;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class OrdenController extends Controller
{
    /**
     * Garantiza que la tabla pago_facturas exista en PostgreSQL sin alterar otras tablas.
     */
    private function asegurarTablaPagoFacturas(): void
    {
        if (!Schema::hasTable('pago_facturas')) {
            Schema::create('pago_facturas', function (Blueprint $table) {
                $table->bigIncrements('id_pago');
                $table->unsignedBigInteger('id_proyecto');
                $table->unsignedBigInteger('id_licitacion')->nullable();
                $table->unsignedBigInteger('id_orden_compra');
                $table->string('numero_oficio', 100);
                $table->date('fecha_oficio');
                $table->unsignedSmallInteger('tipo_documento_id');
                $table->string('rut_proveedor', 15);
                $table->string('razon_social', 255);
                $table->string('numero_factura', 50);
                $table->date('fecha_factura');
                $table->decimal('monto_factura', 15, 0);
                $table->timestamps();

                $table->foreign('id_proyecto')
                    ->references('id')
                    ->on('pacs')
                    ->onDelete('cascade');

                $table->foreign('id_licitacion')
                    ->references('id')
                    ->on('modalidads')
                    ->onDelete('set null');

                $table->foreign('id_orden_compra')
                    ->references('id')
                    ->on('ordens')
                    ->onDelete('cascade');
            });
        }

        PagoFacturaController::asegurarEstructuraFinanzas();
    }

    /**
     * Suma únicamente los montos de facturas vigentes (excluyendo las marcadas como factura_anulada = true).
     */
    private function sumarFacturasVigentes(Orden $orden, ?int $excluirIdPago = null): float
    {
        $query = $orden->pagoFacturas()->where(function ($q) {
            $q->where('factura_anulada', false)->orWhereNull('factura_anulada');
        });
        if ($excluirIdPago !== null) {
            $query->where('id_pago', '!=', $excluirIdPago);
        }
        return (float) $query->sum('monto_factura');
    }

    /**
     * Verifica si el estado seleccionado corresponde a "Enviada a Pago" / "Enviado a Pago".
     */
    private function esEstadoEnviadaAPago($estadoId): bool
    {
        if (!$estadoId) {
            return false;
        }
        $estado = EstadoCompra::find($estadoId);
        if (!$estado) {
            return false;
        }
        $detalle = strtolower(trim($estado->detalle));
        return in_array($detalle, ['enviada a pago', 'enviado a pago'], true);
    }

    /**
     * Extrae, normaliza y valida el listado de facturas (una o varias por oficio)
     * enviadas desde el modal "Antecedentes para pago Departamento L.8.".
     */
    private function obtenerYValidarFacturasPago(Request $request, bool $exigirAlMenosUna = true): array
    {
        $facturas = [];

        // 1. Revisar si vienen múltiples facturas acumuladas en JSON desde el modal
        $json = $request->input('facturas_l8_json');
        if (!empty($json)) {
            $decodificadas = json_decode($json, true);
            if (is_array($decodificadas)) {
                foreach ($decodificadas as $item) {
                    if (is_array($item)) {
                        $facturas[] = [
                            'numero_oficio'     => strtoupper(trim((string) ($item['numero_oficio'] ?? ''))),
                            'fecha_oficio'      => trim((string) ($item['fecha_oficio'] ?? '')),
                            'tipo_documento_id' => (int) ($item['tipo_documento_id'] ?? 0),
                            'rut_proveedor'     => PagoFactura::normalizarRutConGuion($item['rut_proveedor'] ?? ''),
                            'razon_social'      => strtoupper(trim((string) ($item['razon_social'] ?? ''))),
                            'numero_factura'    => str_replace('.', '', trim((string) ($item['numero_factura'] ?? ''))),
                            'fecha_factura'     => trim((string) ($item['fecha_factura'] ?? '')),
                            'monto_factura'     => str_replace(['.', ','], ['', '.'], (string) ($item['monto_factura'] ?? '')),
                        ];
                    }
                }
            }
        }

        // 2. Si además hay una factura digitada en los inputs actuales del modal que no fue agregada al JSON, incluirla
        $numeroFacturaActual = str_replace('.', '', trim((string) $request->input('numero_factura')));
        $montoFacturaActual  = str_replace(['.', ','], ['', '.'], (string) $request->input('monto_factura'));
        $fechaFacturaActual  = trim((string) $request->input('fecha_factura'));

        if ($numeroFacturaActual !== '' || $montoFacturaActual !== '' || $fechaFacturaActual !== '') {
            $candidata = [
                'numero_oficio'     => strtoupper(trim((string) $request->input('numero_oficio'))),
                'fecha_oficio'      => trim((string) $request->input('fecha_oficio')),
                'tipo_documento_id' => (int) $request->input('tipo_documento_id'),
                'rut_proveedor'     => PagoFactura::normalizarRutConGuion($request->input('rut_proveedor')),
                'razon_social'      => strtoupper(trim((string) $request->input('razon_social'))),
                'numero_factura'    => $numeroFacturaActual,
                'fecha_factura'     => $fechaFacturaActual,
                'monto_factura'     => $montoFacturaActual,
            ];

            $yaExisteEnLista = false;
            foreach ($facturas as $f) {
                if (
                    $f['numero_oficio'] === $candidata['numero_oficio'] &&
                    $f['numero_factura'] === $candidata['numero_factura'] &&
                    (string) $f['monto_factura'] === (string) $candidata['monto_factura']
                ) {
                    $yaExisteEnLista = true;
                    break;
                }
            }

            if (!$yaExisteEnLista) {
                $facturas[] = $candidata;
            }
        }

        if (empty($facturas)) {
            if ($exigirAlMenosUna) {
                throw ValidationException::withMessages([
                    'numero_oficio' => 'Debe registrar al menos una factura en los Antecedentes para pago Departamento L.8.',
                ]);
            }
            return [];
        }

        // Validar cada fila de factura que se va a insertar y que la suma no supere el Monto O/C
        $montoOrdenRef = (float) str_replace(['.', ','], ['', '.'], (string) $request->input('monto', 0));
        $sumaFacturasNuevas = 0;

        foreach ($facturas as $idx => $f) {
            $numFila = $idx + 1;
            if ($f['numero_oficio'] === '') {
                throw ValidationException::withMessages(['numero_oficio' => "El N° de Oficio es obligatorio (Factura #{$numFila})."]);
            }
            if ($f['fecha_oficio'] === '') {
                throw ValidationException::withMessages(['fecha_oficio' => "La Fecha de Oficio es obligatoria (Factura #{$numFila})."]);
            }
            if (!in_array($f['tipo_documento_id'], [1, 2, 3, 4, 5], true)) {
                throw ValidationException::withMessages(['tipo_documento_id' => "Seleccione un Tipo de Documento válido (Factura #{$numFila})."]);
            }
            if (!preg_match('/^[0-9]+-[0-9Kk]$/', $f['rut_proveedor'])) {
                throw ValidationException::withMessages(['rut_proveedor' => "El RUT del Proveedor debe ir sin puntos y con guion (Factura #{$numFila})."]);
            }
            if ($f['razon_social'] === '') {
                throw ValidationException::withMessages(['razon_social' => "La Razón Social es obligatoria (Factura #{$numFila})."]);
            }
            if ($f['numero_factura'] === '') {
                throw ValidationException::withMessages(['numero_factura' => "El N° de Factura es obligatorio (Factura #{$numFila})."]);
            }
            if ($f['fecha_factura'] === '') {
                throw ValidationException::withMessages(['fecha_factura' => "La Fecha de Factura es obligatoria (Factura #{$numFila})."]);
            }
            if (!is_numeric($f['monto_factura']) || (float) $f['monto_factura'] <= 0) {
                throw ValidationException::withMessages(['monto_factura' => "El Monto de la Factura debe ser mayor a 0 (Factura #{$numFila})."]);
            }

            $sumaFacturasNuevas += (float) $f['monto_factura'];
            if ($montoOrdenRef > 0 && $sumaFacturasNuevas > $montoOrdenRef) {
                throw ValidationException::withMessages([
                    'monto_factura' => 'El monto acumulado de las facturas ($ ' . number_format($sumaFacturasNuevas, 0, ',', '.') . ') no puede superar el Monto de la Orden de Compra ($ ' . number_format($montoOrdenRef, 0, ',', '.') . ').',
                ]);
            }
        }

        return $facturas;
    }

    /**
     * Inserta cada factura como una fila independiente en la tabla pago_facturas,
     * manteniendo los mismos datos de proyecto, licitación, orden de compra, oficio y proveedor.
     */
    private function guardarPagosFacturas(Orden $orden, array $facturas): void
    {
        if (empty($facturas)) {
            return;
        }

        $this->asegurarTablaPagoFacturas();
        $userId = auth()->id();
        $ahora  = Carbon::now();

        foreach ($facturas as $factura) {
            $nueva = PagoFactura::create([
                'id_proyecto'       => $orden->id_proyecto,
                'id_licitacion'     => $orden->id_licitacion,
                'id_orden_compra'   => $orden->id,
                'numero_oficio'     => $factura['numero_oficio'],
                'fecha_oficio'      => $factura['fecha_oficio'],
                'tipo_documento_id' => (int) $factura['tipo_documento_id'],
                'rut_proveedor'     => $factura['rut_proveedor'],
                'razon_social'      => $factura['razon_social'],
                'numero_factura'    => $factura['numero_factura'],
                'fecha_factura'     => $factura['fecha_factura'],
                'monto_factura'     => $factura['monto_factura'],
                'usuario_registro'  => $userId,
                'estado_finanzas'   => PagoFactura::ESTADO_PENDIENTE,
            ]);

            SeguimientoFactura::create([
                'factura_pago_id'  => $nueva->id_pago,
                'orden_id'         => $orden->id,
                'estado_anterior'  => null,
                'estado_nuevo'     => PagoFactura::ESTADO_PENDIENTE,
                'motivo'           => null,
                'observaciones'    => 'Registro inicial de factura remitida a Finanzas L.8.',
                'fecha_movimiento' => $ahora,
                'usuario_id'       => $userId,
            ]);
        }
    }

    /**
     * Guardado ejecutivo e inmediato en base de datos al hacer clic en "Guardar"
     * dentro del modal de Antecedentes para pago Departamento L.8.
     */
    public function guardarFacturaAjax(Request $request, $id)
    {
        $this->asegurarTablaPagoFacturas();

        $orden    = Orden::findOrFail($id);
        $user     = auth()->user();
        $isAdmin  = $user->hasRole('ADMINISTRADOR') || (int) $user->departamento_id === 7;
        $pacOwner = Pac::find($orden->id_proyecto);

        if (!$isAdmin && $pacOwner && (int) $pacOwner->departamento_id !== (int) $user->departamento_id) {
            return response()->json(['ok' => false, 'message' => 'No tienes permiso para modificar esta orden.'], 403);
        }

        $numeroOficio    = strtoupper(trim((string) $request->input('numero_oficio')));
        $fechaOficio     = trim((string) $request->input('fecha_oficio'));
        $tipoDocumentoId = (int) $request->input('tipo_documento_id');
        $rutProveedor    = PagoFactura::normalizarRutConGuion($request->input('rut_proveedor'));
        $razonSocial     = strtoupper(trim((string) $request->input('razon_social')));
        $numeroFactura   = str_replace('.', '', trim((string) $request->input('numero_factura')));
        $fechaFactura    = trim((string) $request->input('fecha_factura'));
        $montoFactura    = str_replace(['.', ','], ['', '.'], (string) $request->input('monto_factura'));

        if (
            $numeroOficio === '' ||
            $fechaOficio === '' ||
            !in_array($tipoDocumentoId, [1, 2, 3, 4, 5], true) ||
            !preg_match('/^[0-9]+-[0-9Kk]$/', $rutProveedor) ||
            $razonSocial === '' ||
            $numeroFactura === '' ||
            $fechaFactura === '' ||
            !is_numeric($montoFactura) ||
            (float) $montoFactura <= 0
        ) {
            return response()->json([
                'ok'      => false,
                'message' => 'Por favor verifique que todos los campos del oficio y la factura estén completos y sean válidos.',
            ], 422);
        }

        $montoOrdenTotal = (float) str_replace(['.', ','], ['', '.'], (string) ($request->input('monto_oc') ?? $orden->monto));
        $sumaYaRegistrada = $this->sumarFacturasVigentes($orden);
        $saldoDisponible = max(0, $montoOrdenTotal - $sumaYaRegistrada);

        if ((float) $montoFactura > $montoOrdenTotal || ($sumaYaRegistrada + (float) $montoFactura) > $montoOrdenTotal) {
            return response()->json([
                'ok'      => false,
                'message' => 'El monto ingresado ($ ' . number_format((float) $montoFactura, 0, ',', '.') . ') supera la Diferencia por Pagar disponible ($ ' . number_format($saldoDisponible, 0, ',', '.') . '). Monto O/C: $ ' . number_format($montoOrdenTotal, 0, ',', '.') . ', Facturas vigentes: $ ' . number_format($sumaYaRegistrada, 0, ',', '.') . '.',
            ], 422);
        }

        $nuevaFactura = DB::transaction(function () use (
            $orden,
            $request,
            $user,
            $numeroOficio,
            $fechaOficio,
            $tipoDocumentoId,
            $rutProveedor,
            $razonSocial,
            $numeroFactura,
            $fechaFactura,
            $montoFactura
        ) {
            if ($request->filled('estado_id') && $this->esEstadoEnviadaAPago($request->input('estado_id'))) {
                $orden->estado_id = (int) $request->input('estado_id');
                $orden->save();
            }

            $creada = PagoFactura::create([
                'id_proyecto'       => $orden->id_proyecto,
                'id_licitacion'     => $orden->id_licitacion,
                'id_orden_compra'   => $orden->id,
                'numero_oficio'     => $numeroOficio,
                'fecha_oficio'      => $fechaOficio,
                'tipo_documento_id' => $tipoDocumentoId,
                'rut_proveedor'     => $rutProveedor,
                'razon_social'      => $razonSocial,
                'numero_factura'    => $numeroFactura,
                'fecha_factura'     => $fechaFactura,
                'monto_factura'     => $montoFactura,
                'usuario_registro'  => $user->id,
                'estado_finanzas'   => PagoFactura::ESTADO_PENDIENTE,
            ]);

            SeguimientoFactura::create([
                'factura_pago_id'  => $creada->id_pago,
                'orden_id'         => $orden->id,
                'estado_anterior'  => null,
                'estado_nuevo'     => PagoFactura::ESTADO_PENDIENTE,
                'motivo'           => null,
                'observaciones'    => 'Registro inicial de factura remitida a Finanzas L.8.',
                'fecha_movimiento' => Carbon::now(),
                'usuario_id'       => $user->id,
            ]);

            return $creada;
        });

        return response()->json([
            'ok'      => true,
            'factura' => [
                'id_pago'           => $nuevaFactura->id_pago,
                'numero_oficio'     => $nuevaFactura->numero_oficio,
                'fecha_oficio_ymd'  => Carbon::parse($nuevaFactura->fecha_oficio)->format('Y-m-d'),
                'tipo_documento_id' => $nuevaFactura->tipo_documento_id,
                'rut_proveedor'     => $nuevaFactura->rut_proveedor,
                'razon_social'      => $nuevaFactura->razon_social,
                'numero_factura'    => $nuevaFactura->numero_factura,
                'fecha_factura'     => Carbon::parse($nuevaFactura->fecha_factura)->format('d-m-Y'),
                'fecha_factura_ymd' => Carbon::parse($nuevaFactura->fecha_factura)->format('Y-m-d'),
                'monto_factura'     => number_format((float) $nuevaFactura->monto_factura, 0, ',', '.'),
                'monto_raw'         => (float) $nuevaFactura->monto_factura,
                'estado_finanzas'   => $nuevaFactura->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE,
                'estado_label'      => $nuevaFactura->estado_finanzas_label,
                'motivo_devolucion' => $nuevaFactura->motivo_devolucion ?: '',
                'factura_anulada'   => (bool) $nuevaFactura->factura_anulada,
            ],
            'total_facturas' => $orden->pagoFacturas()->count(),
            'suma_facturas'  => $this->sumarFacturasVigentes($orden),
        ]);
    }

    /**
     * Modifica vía AJAX una factura ya registrada en la tabla pago_facturas sin salir del modal.
     * Si la factura se encontraba en estado DEVUELTO ANTECEDENTES, al subsanarse y guardarse
     * regresa automáticamente al estado PENDIENTE DE REVISION conservando todo su historial.
     */
    public function actualizarFacturaAjax(Request $request, $id_pago)
    {
        $this->asegurarTablaPagoFacturas();

        $pagoFactura = PagoFactura::findOrFail($id_pago);
        $orden       = Orden::findOrFail($pagoFactura->id_orden_compra);
        $user        = auth()->user();
        $isAdmin     = $user->hasRole('ADMINISTRADOR') || (int) $user->departamento_id === 7;
        $pacOwner    = Pac::find($orden->id_proyecto);

        if (!$isAdmin && $pacOwner && (int) $pacOwner->departamento_id !== (int) $user->departamento_id) {
            return response()->json(['ok' => false, 'message' => 'No tienes permiso para modificar esta factura.'], 403);
        }

        if (($pagoFactura->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE) !== PagoFactura::ESTADO_DEVUELTO) {
            return response()->json([
                'ok'      => false,
                'message' => 'Solo se pueden modificar facturas en estado DEVUELTO ANTECEDENTES por el Departamento de Finanzas.',
            ], 422);
        }

        if ((bool) $pagoFactura->factura_anulada) {
            return response()->json([
                'ok'      => false,
                'message' => 'Esta factura está marcada como ANULADA. Debe registrar una nueva factura de reemplazo sin modificar el registro anulado.',
            ], 422);
        }

        $numeroOficio    = strtoupper(trim((string) $request->input('numero_oficio')));
        $fechaOficio     = trim((string) $request->input('fecha_oficio'));
        $tipoDocumentoId = (int) $request->input('tipo_documento_id');
        $rutProveedor    = PagoFactura::normalizarRutConGuion($request->input('rut_proveedor'));
        $razonSocial     = strtoupper(trim((string) $request->input('razon_social')));
        $numeroFactura   = str_replace('.', '', trim((string) $request->input('numero_factura')));
        $fechaFactura    = trim((string) $request->input('fecha_factura'));
        $montoFactura    = str_replace(['.', ','], ['', '.'], (string) $request->input('monto_factura'));

        if (
            $numeroOficio === '' ||
            $fechaOficio === '' ||
            !in_array($tipoDocumentoId, [1, 2, 3, 4, 5], true) ||
            !preg_match('/^[0-9]+-[0-9Kk]$/', $rutProveedor) ||
            $razonSocial === '' ||
            $numeroFactura === '' ||
            $fechaFactura === '' ||
            !is_numeric($montoFactura) ||
            (float) $montoFactura <= 0
        ) {
            return response()->json([
                'ok'      => false,
                'message' => 'Por favor verifique que todos los campos del oficio y la factura estén completos y sean válidos.',
            ], 422);
        }

        $montoOrdenTotal = (float) str_replace(['.', ','], ['', '.'], (string) ($request->input('monto_oc') ?? $orden->monto));
        $sumaOtrasFacturas = $this->sumarFacturasVigentes($orden, (int) $pagoFactura->id_pago);
        $saldoDisponible = max(0, $montoOrdenTotal - $sumaOtrasFacturas);

        if ((float) $montoFactura > $montoOrdenTotal || ($sumaOtrasFacturas + (float) $montoFactura) > $montoOrdenTotal) {
            return response()->json([
                'ok'      => false,
                'message' => 'El monto modificado ($ ' . number_format((float) $montoFactura, 0, ',', '.') . ') más las demás facturas registradas ($ ' . number_format($sumaOtrasFacturas, 0, ',', '.') . ') supera el Monto de la Orden de Compra ($ ' . number_format($montoOrdenTotal, 0, ',', '.') . '). Saldo máximo permitido: $ ' . number_format($saldoDisponible, 0, ',', '.') . '.',
            ], 422);
        }

        try {
            DB::transaction(function () use (
                $pagoFactura,
                $user,
                $numeroOficio,
                $fechaOficio,
                $tipoDocumentoId,
                $rutProveedor,
                $razonSocial,
                $numeroFactura,
                $fechaFactura,
                $montoFactura
            ) {
                $bloqueada = PagoFactura::where('id_pago', $pagoFactura->id_pago)->lockForUpdate()->firstOrFail();
                $estadoActual = $bloqueada->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;
                if ($estadoActual !== PagoFactura::ESTADO_DEVUELTO || (bool) $bloqueada->factura_anulada) {
                    throw new \RuntimeException('La factura ya fue gestionada o se encuentra anulada.');
                }

                $ahora = Carbon::now();
                $bloqueada->update([
                    'numero_oficio'          => $numeroOficio,
                    'fecha_oficio'           => $fechaOficio,
                    'tipo_documento_id'      => $tipoDocumentoId,
                    'rut_proveedor'          => $rutProveedor,
                    'razon_social'           => $razonSocial,
                    'numero_factura'         => $numeroFactura,
                    'fecha_factura'          => $fechaFactura,
                    'monto_factura'          => $montoFactura,
                    'estado_finanzas'        => PagoFactura::ESTADO_PENDIENTE,
                    'fecha_ultima_gestion'   => $ahora,
                    'usuario_ultima_gestion' => $user->id,
                ]);

                SeguimientoFactura::create([
                    'factura_pago_id'  => $bloqueada->id_pago,
                    'orden_id'         => $bloqueada->id_orden_compra,
                    'estado_anterior'  => $estadoActual,
                    'estado_nuevo'     => PagoFactura::ESTADO_PENDIENTE,
                    'motivo'           => $bloqueada->motivo_devolucion,
                    'observaciones'    => 'Antecedentes subsanados y reingresados a Finanzas L.8 por departamento de origen.',
                    'fecha_movimiento' => $ahora,
                    'usuario_id'       => $user->id,
                ]);

                Bitacora::create([
                    'user_id'     => $user->id,
                    'modulo'      => 'Facturas Devueltas',
                    'accion'      => 'SUBSANAR FACTURA DEVUELTA',
                    'descripcion' => "Factura N° {$bloqueada->numero_factura} (ID Pago {$bloqueada->id_pago}, Oficio {$bloqueada->numero_oficio}) corregida y reenviada a Pendiente de Revisión.",
                    'ip'          => request()->ip(),
                    'user_agent'  => request()->userAgent(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $pagoFactura->refresh();

        return response()->json([
            'ok'      => true,
            'factura' => [
                'id_pago'           => $pagoFactura->id_pago,
                'numero_oficio'     => $pagoFactura->numero_oficio,
                'fecha_oficio_ymd'  => Carbon::parse($pagoFactura->fecha_oficio)->format('Y-m-d'),
                'tipo_documento_id' => $pagoFactura->tipo_documento_id,
                'rut_proveedor'     => $pagoFactura->rut_proveedor,
                'razon_social'      => $pagoFactura->razon_social,
                'numero_factura'    => $pagoFactura->numero_factura,
                'fecha_factura'     => Carbon::parse($pagoFactura->fecha_factura)->format('d-m-Y'),
                'fecha_factura_ymd' => Carbon::parse($pagoFactura->fecha_factura)->format('Y-m-d'),
                'monto_factura'     => number_format((float) $pagoFactura->monto_factura, 0, ',', '.'),
                'monto_raw'         => (float) $pagoFactura->monto_factura,
                'estado_finanzas'   => $pagoFactura->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE,
                'estado_label'      => $pagoFactura->estado_finanzas_label,
                'motivo_devolucion' => $pagoFactura->motivo_devolucion ?: '',
                'factura_anulada'   => (bool) $pagoFactura->factura_anulada,
            ],
            'total_facturas' => $orden->pagoFacturas()->count(),
            'suma_facturas'  => $this->sumarFacturasVigentes($orden),
        ]);
    }

    /**
     * Elimina vía AJAX una factura registrada en la tabla pago_facturas sin salir del modal.
     */
    public function eliminarFacturaAjax(Request $request, $id_pago)
    {
        $this->asegurarTablaPagoFacturas();

        $pagoFactura = PagoFactura::findOrFail($id_pago);
        $orden       = Orden::findOrFail($pagoFactura->id_orden_compra);
        $user        = auth()->user();
        $isAdmin     = $user->hasRole('ADMINISTRADOR') || (int) $user->departamento_id === 7;
        $pacOwner    = Pac::find($orden->id_proyecto);

        if (!$isAdmin && $pacOwner && (int) $pacOwner->departamento_id !== (int) $user->departamento_id) {
            return response()->json(['ok' => false, 'message' => 'No tienes permiso para eliminar esta factura.'], 403);
        }

        // Regla 15: No eliminar físicamente antecedentes financieros ni facturas ya gestionadas en Finanzas
        if (
            in_array($pagoFactura->estado_finanzas, [PagoFactura::ESTADO_PAGADO, PagoFactura::ESTADO_DEVUELTO, PagoFactura::ESTADO_REVISADO], true) ||
            $pagoFactura->pagoFinanza()->exists()
        ) {
            return response()->json([
                'ok'      => false,
                'message' => 'No se puede eliminar físicamente una factura que ya cuenta con gestión o movimientos en el Departamento de Finanzas.',
            ], 422);
        }

        $pagoFactura->delete();

        return response()->json([
            'ok'             => true,
            'id_pago'        => (int) $id_pago,
            'total_facturas' => $orden->pagoFacturas()->count(),
            'suma_facturas'  => $this->sumarFacturasVigentes($orden),
        ]);
    }

    public function index()
    {
        $user     = auth()->user();
        $dotacion = $user->departamento_id;
        $isAdmin  = $user->hasRole('ADMINISTRADOR') || (int) $dotacion === 7;

        if ($isAdmin) {
            $ordenes = Orden::with('estadocompra', 'pac.especie', 'licitacion')->orderBy('id', 'desc')->get();
        } else {
            $ordenes = Orden::whereHas('pac', function ($query) use ($dotacion) {
                $query->where('departamento_id', $dotacion);
            })->with('estadocompra', 'pac.especie', 'licitacion')->orderBy('id', 'desc')->get();
        }

        $ordenes->transform(function ($orden) {
            $fechaActual       = Carbon::now();
            $fechaRegistro     = Carbon::parse($orden->updated_at);
            $diasTranscurridos = $fechaActual->diffInDays($fechaRegistro);

            if ($orden->estado_id == 1 && $diasTranscurridos >= 20) {
                $orden->auditoria = '<span style="color: red;"><strong>Han pasado ' . $diasTranscurridos . ' dias sin actualizar</strong></span>';
            } else {
                $orden->auditoria = '<span style="color: green;"><strong>Sin observacion</strong></span>';
            }
            return $orden;
        });

        $pac = Pac::first();

        if ($pac === null) {
            return view('ordenes.index', ['mensaje' => 'NO HAY REGISTROS']);
        }

        $ordenesCount = $ordenes ? $ordenes->count() : 0;

        if ($ordenesCount == 0) {
            return view('ordenes.index', ['pac' => $pac, 'ordenesCount' => $ordenesCount, 'mensaje' => 'NO HAY REGISTROS']);
        }

        return view('ordenes.index', ['ordenes' => $ordenes, 'pac' => $pac, 'ordenesCount' => $ordenesCount]);
    }

    public function create(Request $request, $pac, $modalidad, $numero, $id_mod)
    {
        $this->asegurarTablaPagoFacturas();

        $pac_id         = $pac;
        $modalidades    = Modalidad::all();
        $tipocompras    = Tipocompra::all();
        $estados        = EstadoLicitacion::all();
        $estadocompras  = EstadoCompra::all();
        $tiposDocumento = PagoFactura::TIPOS_DOCUMENTO;

        $modalidad_obj = Modalidad::find($id_mod);
        $id_mod        = $modalidad_obj ? $modalidad_obj->id : null;

        return view('ordenes.create', compact(
            'pac_id',
            'id_mod',
            'tipocompras',
            'estados',
            'modalidades',
            'numero',
            'modalidad',
            'estadocompras',
            'tiposDocumento'
        ));
    }

    public function store(Request $request, $pac_id, $id_mod)
    {
        $pac     = Pac::findOrFail($pac_id);
        $user    = auth()->user();
        $isAdmin = $user->hasRole('ADMINISTRADOR') || (int) $user->departamento_id === 7;

        if (!$isAdmin && (int) $pac->departamento_id !== (int) $user->departamento_id) {
            abort(403, 'No tienes permiso para crear ordenes en este PAC.');
        }

        $montoLimpio = str_replace(['.', ','], ['', '.'], $request->monto);

        $request->merge([
            'numero' => strtoupper(str_replace('/', '-', $request->numero)),
            'monto'  => $montoLimpio,
        ]);

        $request->validate([
            'numero'            => 'required|string|max:15|regex:/^[A-Z0-9-]+$/',
            'estado_id'         => 'required|exists:estado_compras,id',
            'observacion'       => 'nullable|string|max:1000',
            'monto'             => 'required|numeric|min:0',
            'fecha_seguimiento' => 'required|date',
        ], [
            'numero.regex'  => 'El numero de orden solo permite letras, numeros y guiones (-).',
            'numero.max'    => 'El numero de orden no puede superar los 15 caracteres.',
            'monto.numeric' => 'El monto debe ser un valor numerico.',
        ]);

        $requierePago = $this->esEstadoEnviadaAPago($request->estado_id);
        $facturasParaGuardar = [];

        if ($requierePago) {
            $facturasParaGuardar = $this->obtenerYValidarFacturasPago($request, true);
        }

        DB::transaction(function () use ($request, $pac_id, $id_mod, $facturasParaGuardar) {
            $orden                    = new Orden();
            $orden->numero            = $request->numero;
            $orden->estado_id         = $request->estado_id;
            $orden->observacion       = $request->observacion;
            $orden->monto             = $request->monto;
            $orden->id_proyecto       = $pac_id;
            $orden->id_licitacion     = $id_mod;
            $orden->fecha_seguimiento = $request->fecha_seguimiento;
            $orden->save();

            if (!empty($facturasParaGuardar)) {
                $this->guardarPagosFacturas($orden, $facturasParaGuardar);
            }
        });

        return redirect()->route('ordenes.index')->with('success', 'Orden de compra guardada correctamente.');
    }

    public function edit($id)
    {
        $this->asegurarTablaPagoFacturas();

        $orden    = Orden::findOrFail($id);
        $user     = auth()->user();
        $isAdmin  = $user->hasRole('ADMINISTRADOR') || (int) $user->departamento_id === 7;
        $pacOwner = Pac::find($orden->id_proyecto);

        if (!$isAdmin && $pacOwner && (int) $pacOwner->departamento_id !== (int) $user->departamento_id) {
            abort(403, 'No tienes permiso para editar esta orden.');
        }

        $pac            = $pacOwner;
        $tipocompras    = Tipocompra::all();
        $estados        = EstadoLicitacion::all();
        $modalidad      = Modalidad::find($orden->id_licitacion);
        $estadocompras  = EstadoCompra::all();
        $tiposDocumento = PagoFactura::TIPOS_DOCUMENTO;
        $pagosFacturas  = $orden->pagoFacturas()->orderBy('id_pago', 'asc')->get();
        $pagoFactura    = $pagosFacturas->last();

        return view('ordenes.edit', compact(
            'orden',
            'tipocompras',
            'estados',
            'pac',
            'modalidad',
            'estadocompras',
            'tiposDocumento',
            'pagoFactura',
            'pagosFacturas'
        ));
    }

    public function update(Request $request, $id)
    {
        $request->merge([
            'numero' => strtoupper(str_replace('/', '-', $request->numero))
        ]);

        $request->validate([
            'numero'            => 'required|string|max:15|regex:/^[A-Z0-9-]+$/',
            'estado_id'         => 'required|exists:estado_compras,id',
            'observacion'       => 'nullable',
            'monto'             => 'required',
            'fecha_seguimiento' => 'nullable',
        ], [
            'numero.regex' => 'El numero de orden solo permite letras, numeros y guiones (-).',
            'numero.max'   => 'El numero de orden no puede superar los 15 caracteres.',
        ]);

        $monto    = str_replace(['.', ','], ['', '.'], $request->monto);
        $orden    = Orden::findOrFail($id);
        $user     = auth()->user();
        $isAdmin  = $user->hasRole('ADMINISTRADOR') || (int) $user->departamento_id === 7;
        $pacOwner = Pac::find($orden->id_proyecto);

        if (!$isAdmin && $pacOwner && (int) $pacOwner->departamento_id !== (int) $user->departamento_id) {
            abort(403, 'No tienes permiso para modificar esta orden.');
        }

        $requierePago        = $this->esEstadoEnviadaAPago($request->estado_id);
        $facturasParaGuardar = [];

        if ($requierePago) {
            $yaTieneFacturasEnBD = $orden->pagoFacturas()->exists();
            $facturasParaGuardar = $this->obtenerYValidarFacturasPago($request, !$yaTieneFacturasEnBD);
        }

        DB::transaction(function () use ($orden, $request, $monto, $facturasParaGuardar) {
            $orden->numero            = $request->numero;
            $orden->estado_id         = $request->estado_id;
            $orden->observacion       = $request->observacion;
            $orden->monto             = $monto;
            $orden->fecha_seguimiento = $request->fecha_seguimiento;
            // id_proyecto e id_licitacion son inmutables una vez creada la orden
            $orden->save();

            if (!empty($facturasParaGuardar)) {
                $this->guardarPagosFacturas($orden, $facturasParaGuardar);
            }
        });

        return redirect()->route('ordenes.index')->with('mensaje', 'Se actualizo el registro correctamente');
    }

    public function destroy($id)
    {
        $orden    = Orden::findOrFail($id);
        $user     = auth()->user();
        $isAdmin  = $user->hasRole('ADMINISTRADOR') || (int) $user->departamento_id === 7;
        $pacOwner = Pac::find($orden->id_proyecto);

        if (!$isAdmin && $pacOwner && (int) $pacOwner->departamento_id !== (int) $user->departamento_id) {
            abort(403, 'No tienes permiso para eliminar esta orden.');
        }

        $orden->delete();

        return redirect()->route('ordenes.index')->with('mensaje', 'Se elimino el registro correctamente');
    }

    /**
     * Módulo de Gestión de Facturas Devueltas por Finanzas (pendientes de subsanación / reemplazo).
     */
    public function facturasDevueltas(Request $request)
    {
        $this->asegurarTablaPagoFacturas();

        $user    = auth()->user();
        $deptoId = $user->departamento_id;
        $esGlobal = $user->hasAnyRole(['ADMINISTRADOR', 'JEFE FINANZAS', 'OFICINA PROCESOS Y RIESGOS']) || (int) $deptoId === 7;

        $query = PagoFactura::with([
            'pac.departamento',
            'orden',
            'seguimientos.usuario',
            'facturasReemplazo',
        ])
            ->where('estado_finanzas', PagoFactura::ESTADO_DEVUELTO)
            ->whereDoesntHave('facturasReemplazo');

        if (!$esGlobal) {
            $query->whereHas('pac', function ($q) use ($deptoId) {
                $q->where('departamento_id', $deptoId);
            });
        } elseif ($request->filled('departamento_id')) {
            $depFiltro = (int) $request->input('departamento_id');
            $query->whereHas('pac', function ($q) use ($depFiltro) {
                $q->where('departamento_id', $depFiltro);
            });
        }

        if ($request->filled('numero_oficio')) {
            $of = strtoupper(trim((string) $request->input('numero_oficio')));
            $query->whereRaw("UPPER(COALESCE(numero_oficio, '')) LIKE ?", ["%{$of}%"]);
        }

        if ($request->filled('orden_compra')) {
            $oc = strtoupper(trim((string) $request->input('orden_compra')));
            $query->whereHas('orden', function ($q) use ($oc) {
                $q->whereRaw("UPPER(COALESCE(numero, '')) LIKE ?", ["%{$oc}%"]);
            });
        }

        if ($request->filled('numero_factura')) {
            $nf = strtoupper(trim((string) $request->input('numero_factura')));
            $query->whereRaw("UPPER(TRIM(COALESCE(numero_factura, ''))) = ?", [$nf]);
        }

        if ($request->filled('proveedor')) {
            $prov = strtoupper(trim((string) $request->input('proveedor')));
            $query->where(function ($q) use ($prov) {
                $q->whereRaw("UPPER(COALESCE(rut_proveedor, '')) LIKE ?", ["%{$prov}%"])
                  ->orWhereRaw("UPPER(COALESCE(razon_social, '')) LIKE ?", ["%{$prov}%"]);
            });
        }

        $facturasDevueltas = $query
            ->orderByDesc('fecha_devolucion')
            ->orderByDesc('id_pago')
            ->paginate(15)
            ->withQueryString();

        $departamentos = $esGlobal
            ? Departamento::orderBy('detalle')->get()
            : Departamento::where('id', $deptoId)->get();

        $estadosDisponibles = [
            PagoFactura::ESTADO_DEVUELTO => PagoFactura::ESTADOS_FINANZAS[PagoFactura::ESTADO_DEVUELTO] ?? 'Devolver antecedentes Depto.',
        ];

        return view('ordenes.facturas_devueltas', compact(
            'facturasDevueltas',
            'departamentos',
            'estadosDisponibles',
            'esGlobal'
        ));
    }

    /**
     * Retorna vía AJAX los datos de una factura devuelta específica + saldo disponible de su O/C.
     */
    public function obtenerFacturaDevueltaAjax($id_pago)
    {
        $this->asegurarTablaPagoFacturas();

        $f = PagoFactura::with(['pac.departamento', 'orden', 'seguimientos.usuario', 'facturasReemplazo'])
            ->findOrFail($id_pago);

        $user     = auth()->user();
        $esGlobal = $user->hasAnyRole(['ADMINISTRADOR', 'JEFE FINANZAS', 'OFICINA PROCESOS Y RIESGOS']) || (int) $user->departamento_id === 7;
        if (!$esGlobal && $f->pac && (int) $f->pac->departamento_id !== (int) $user->departamento_id) {
            return response()->json(['ok' => false, 'message' => 'No cuenta con permisos para gestionar esta factura.'], 403);
        }

        if ($f->estado_finanzas !== PagoFactura::ESTADO_DEVUELTO) {
            return response()->json(['ok' => false, 'message' => 'Esta factura ya no se encuentra en estado Devuelto antecedentes.'], 422);
        }

        if ($f->facturasReemplazo->isNotEmpty()) {
            return response()->json(['ok' => false, 'message' => 'Esta factura anulada ya cuenta con una factura de reemplazo registrada.'], 422);
        }

        $orden = $f->orden;
        $montoOC = $orden ? (float) str_replace('.', '', (string) $orden->monto) : 0.0;
        $sumaVigentes = $orden ? $this->sumarFacturasVigentes($orden) : 0.0;
        $sumaOtrasVigentes = $orden ? $this->sumarFacturasVigentes($orden, (int) $f->id_pago) : 0.0;
        $diferenciaDisponible = max(0.0, $montoOC - $sumaVigentes);

        $ultimoSegDev = $f->seguimientos
            ->where('estado_nuevo', PagoFactura::ESTADO_DEVUELTO)
            ->sortByDesc('id')
            ->first();

        return response()->json([
            'ok'      => true,
            'factura' => [
                'id_pago'                => $f->id_pago,
                'id_orden_compra'        => $f->id_orden_compra,
                'numero_orden_compra'    => $orden?->numero ?? (string) $f->id_orden_compra,
                'departamento'           => $f->pac?->departamento?->detalle ?? '-',
                'numero_oficio'          => $f->numero_oficio,
                'fecha_oficio_ymd'       => $f->fecha_oficio ? Carbon::parse($f->fecha_oficio)->format('Y-m-d') : '',
                'fecha_oficio_format'    => $f->fecha_oficio ? Carbon::parse($f->fecha_oficio)->format('d-m-Y') : '-',
                'tipo_documento_id'      => $f->tipo_documento_id,
                'tipo_documento_nombre'  => $f->tipo_documento_nombre,
                'rut_proveedor'          => $f->rut_proveedor,
                'razon_social'           => $f->razon_social,
                'numero_factura'         => $f->numero_factura,
                'fecha_factura_ymd'      => $f->fecha_factura ? Carbon::parse($f->fecha_factura)->format('Y-m-d') : '',
                'fecha_factura_format'   => $f->fecha_factura ? Carbon::parse($f->fecha_factura)->format('d-m-Y') : '-',
                'monto_raw'              => (float) $f->monto_factura,
                'monto_format'           => number_format((float) $f->monto_factura, 0, ',', '.'),
                'factura_anulada'        => (bool) $f->factura_anulada,
                'estado_finanzas'        => $f->estado_finanzas,
                'estado_label'           => $f->estado_finanzas_label,
                'motivo_devolucion'      => $ultimoSegDev?->motivo ?: ($f->motivo_devolucion ?: ''),
            ],
            'resumen_oc' => [
                'monto_oc'              => $montoOC,
                'suma_vigentes'         => $sumaVigentes,
                'suma_otras_vigentes'   => $sumaOtrasVigentes,
                'diferencia_disponible' => $diferenciaDisponible,
            ],
        ]);
    }

    /**
     * Reemplaza una factura devuelta que tiene Factura Anulada = true sobre la misma fila (Opción 1),
     * evitando duplicidad de registros en la O/C y conservando el detalle de la factura anulada en seguimiento_facturas.
     */
    public function reemplazarFacturaAnuladaAjax(Request $request, $id_pago)
    {
        $this->asegurarTablaPagoFacturas();

        $user     = auth()->user();
        $esGlobal = $user->hasAnyRole(['ADMINISTRADOR', 'JEFE FINANZAS', 'OFICINA PROCESOS Y RIESGOS']) || (int) $user->departamento_id === 7;

        $numeroOficio    = strtoupper(trim((string) $request->input('numero_oficio')));
        $fechaOficio     = trim((string) $request->input('fecha_oficio'));
        $tipoDocumentoId = (int) $request->input('tipo_documento_id');
        $rutProveedor    = PagoFactura::normalizarRutConGuion($request->input('rut_proveedor'));
        $razonSocial     = strtoupper(trim((string) $request->input('razon_social')));
        $numeroFactura   = str_replace('.', '', trim((string) $request->input('numero_factura')));
        $fechaFactura    = trim((string) $request->input('fecha_factura'));
        $montoFactura    = str_replace(['.', ','], ['', '.'], (string) $request->input('monto_factura'));

        if (
            $numeroOficio === '' ||
            $fechaOficio === '' ||
            !in_array($tipoDocumentoId, [1, 2, 3, 4, 5], true) ||
            !preg_match('/^[0-9]+-[0-9Kk]$/', $rutProveedor) ||
            $razonSocial === '' ||
            $numeroFactura === '' ||
            $fechaFactura === '' ||
            !is_numeric($montoFactura) ||
            (float) $montoFactura <= 0
        ) {
            return response()->json([
                'ok'      => false,
                'message' => 'Verifique que N° Oficio, Fecha Oficio, Tipo Documento, N° Nueva Factura, Fecha, Monto (> 0), RUT Proveedor y Razón Social estén completos y sean válidos.',
            ], 422);
        }

        try {
            $facturaActualizada = DB::transaction(function () use ($id_pago, $user, $esGlobal, $numeroOficio, $fechaOficio, $tipoDocumentoId, $rutProveedor, $razonSocial, $numeroFactura, $fechaFactura, $montoFactura) {
                $original = PagoFactura::with('pac')->where('id_pago', $id_pago)->lockForUpdate()->firstOrFail();
                $orden    = Orden::where('id', $original->id_orden_compra)->lockForUpdate()->firstOrFail();

                if (!$esGlobal && $original->pac && (int) $original->pac->departamento_id !== (int) $user->departamento_id) {
                    throw new \RuntimeException('No cuenta con permisos para reemplazar esta factura.');
                }

                if ($original->estado_finanzas !== PagoFactura::ESTADO_DEVUELTO || !(bool) $original->factura_anulada) {
                    throw new \RuntimeException('Solo se puede emitir factura de reemplazo para facturas devueltas y marcadas como Anuladas.');
                }

                $montoOC = (float) str_replace('.', '', (string) $orden->monto);
                $sumaOtrasVigentes = $this->sumarFacturasVigentes($orden, (int) $original->id_pago);
                $diferenciaDisponible = max(0.0, $montoOC - $sumaOtrasVigentes);

                if ((float) $montoFactura > $diferenciaDisponible) {
                    throw new \RuntimeException(
                        'El monto de la nueva factura ($ ' . number_format((float) $montoFactura, 0, ',', '.')
                        . ') supera la Diferencia Disponible de la Orden de Compra ($ '
                        . number_format($diferenciaDisponible, 0, ',', '.') . ').'
                    );
                }

                $oficioAnterior = $original->numero_oficio;
                $numAnterior    = $original->numero_factura;
                $fechaAnterior  = $original->fecha_factura ? Carbon::parse($original->fecha_factura)->format('d-m-Y') : '-';
                $montoAnterior  = (float) $original->monto_factura;
                $motivoAnterior = $original->motivo_devolucion;
                $ahora          = Carbon::now();

                $original->update([
                    'numero_oficio'          => $numeroOficio,
                    'fecha_oficio'           => $fechaOficio,
                    'tipo_documento_id'      => $tipoDocumentoId,
                    'rut_proveedor'          => $rutProveedor,
                    'razon_social'           => $razonSocial,
                    'numero_factura'         => $numeroFactura,
                    'fecha_factura'          => $fechaFactura,
                    'monto_factura'          => (float) $montoFactura,
                    'estado_finanzas'        => PagoFactura::ESTADO_PENDIENTE,
                    'factura_anulada'        => false,
                    'motivo_devolucion'      => null,
                    'fecha_ultima_gestion'   => $ahora,
                    'usuario_ultima_gestion' => $user->id,
                ]);

                SeguimientoFactura::create([
                    'factura_pago_id'  => $original->id_pago,
                    'orden_id'         => $original->id_orden_compra,
                    'estado_anterior'  => PagoFactura::ESTADO_DEVUELTO,
                    'estado_nuevo'     => PagoFactura::ESTADO_PENDIENTE,
                    'motivo'           => $motivoAnterior,
                    'observaciones'    => "Reemplazo de factura anulada N° {$numAnterior} (Oficio {$oficioAnterior}, Fecha: {$fechaAnterior}, Monto: $ " . number_format($montoAnterior, 0, ',', '.') . ") por nueva Factura N° {$numeroFactura} (Oficio {$numeroOficio}, $ " . number_format((float) $montoFactura, 0, ',', '.') . ").",
                    'fecha_movimiento' => $ahora,
                    'usuario_id'       => $user->id,
                ]);

                Bitacora::create([
                    'user_id'     => $user->id,
                    'modulo'      => 'Facturas Devueltas',
                    'accion'      => 'REEMPLAZO FACTURA ANULADA',
                    'descripcion' => "Factura anulada ID #{$original->id_pago} (N° {$numAnterior}, Oficio {$oficioAnterior}, $ " . number_format($montoAnterior, 0, ',', '.') . ") reemplazada sobre el mismo registro por Factura N° {$numeroFactura} (Oficio {$numeroOficio}) por $ " . number_format((float) $montoFactura, 0, ',', '.') . ".",
                    'ip'          => request()->ip(),
                    'user_agent'  => request()->userAgent(),
                ]);

                return $original;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok'            => true,
            'nueva_factura' => [
                'id_pago'        => $facturaActualizada->id_pago,
                'numero_factura' => $facturaActualizada->numero_factura,
            ],
        ]);
    }

    /**
     * Módulo de Consulta y Seguimiento Consolidado de Órdenes de Compra y Facturas.
     * Regla de presentación: UNA FILA POR FACTURA (sin duplicaciones por relaciones 1:N).
     */
    public function consultaSeguimiento(Request $request)
    {
        $this->asegurarTablaPagoFacturas();

        $user     = auth()->user();
        $deptoId  = (int) $user->departamento_id;
        $esGlobal = $user->hasAnyRole([
            'ADMINISTRADOR',
            'JEFE FINANZAS',
            'REVISOR',
            'OFICINA DE PARTES',
            'OFICINA PROCESOS Y RIESGOS',
            'OFICINA PAGO DE FACTURA',
            'OFICINA TESORERÍA',
            'OFICINA TESORERIA',
        ]) || $deptoId === 7;

        $anioFiltro       = $request->filled('anio') ? (int) $request->input('anio') : null;
        $deptoFiltro      = $request->filled('departamento_id') ? (int) $request->input('departamento_id') : null;
        $licitacionFiltro = $request->filled('licitacion') ? strtoupper(trim((string) $request->input('licitacion'))) : null;
        $ordenFiltro      = $request->filled('orden_compra') ? strtoupper(trim((string) $request->input('orden_compra'))) : null;
        $especieFiltro    = $request->filled('especie') ? strtoupper(trim((string) $request->input('especie'))) : null;
        $rutFiltro        = $request->filled('rut_proveedor') ? strtoupper(str_replace('.', '', trim((string) $request->input('rut_proveedor')))) : null;
        $facturaFiltro    = $request->filled('numero_factura') ? strtoupper(trim((string) $request->input('numero_factura'))) : null;
        $tipoDocFiltro    = $request->filled('tipo_documento_id') ? (int) $request->input('tipo_documento_id') : null;
        $estadoFiltro     = $request->filled('estado_finanzas') ? trim((string) $request->input('estado_finanzas')) : null;

        $query = PagoFactura::with([
            'orden.licitacion',
            'orden.pac.departamento',
            'orden.pac.especie',
            'pac.departamento',
            'pac.especie',
            'licitacion',
            'seguimientos' => function ($q) {
                $q->orderByDesc('fecha_movimiento')->orderByDesc('id');
            },
        ])
            ->when(!$esGlobal, function ($q) use ($deptoId) {
                $q->whereHas('pac', function ($pq) use ($deptoId) {
                    $pq->where('departamento_id', $deptoId);
                });
            })
            ->when($esGlobal && $deptoFiltro, function ($q) use ($deptoFiltro) {
                $q->whereHas('pac', function ($pq) use ($deptoFiltro) {
                    $pq->where('departamento_id', $deptoFiltro);
                });
            })
            ->when($anioFiltro, function ($q) use ($anioFiltro) {
                $q->whereHas('orden', function ($oq) use ($anioFiltro) {
                    $oq->whereRaw('EXTRACT(YEAR FROM COALESCE(fecha_seguimiento, created_at)) = ?', [$anioFiltro]);
                });
            })
            ->when($licitacionFiltro, function ($q) use ($licitacionFiltro) {
                $q->where(function ($sub) use ($licitacionFiltro) {
                    $sub->whereHas('orden.licitacion', function ($lq) use ($licitacionFiltro) {
                        $lq->whereRaw("UPPER(COALESCE(numero, '')) LIKE ?", ["%{$licitacionFiltro}%"]);
                    })->orWhereHas('licitacion', function ($lq) use ($licitacionFiltro) {
                        $lq->whereRaw("UPPER(COALESCE(numero, '')) LIKE ?", ["%{$licitacionFiltro}%"]);
                    });
                });
            })
            ->when($ordenFiltro, function ($q) use ($ordenFiltro) {
                $q->whereHas('orden', function ($oq) use ($ordenFiltro) {
                    $oq->whereRaw("UPPER(COALESCE(numero, '')) LIKE ?", ["%{$ordenFiltro}%"])
                       ->orWhereRaw('CAST(id AS TEXT) LIKE ?', ["%{$ordenFiltro}%"]);
                });
            })
            ->when($especieFiltro, function ($q) use ($especieFiltro) {
                $q->whereHas('pac.especie', function ($eq) use ($especieFiltro) {
                    $eq->whereRaw("UPPER(COALESCE(detalle, '')) LIKE ?", ["%{$especieFiltro}%"]);
                });
            })
            ->when($rutFiltro, function ($q) use ($rutFiltro) {
                $q->whereRaw("REPLACE(UPPER(COALESCE(rut_proveedor, '')), '.', '') LIKE ?", ["%{$rutFiltro}%"]);
            })
            ->when($facturaFiltro, function ($q) use ($facturaFiltro) {
                $q->whereRaw("UPPER(COALESCE(numero_factura, '')) LIKE ?", ["%{$facturaFiltro}%"]);
            })
            ->when($tipoDocFiltro, function ($q) use ($tipoDocFiltro) {
                $q->where('tipo_documento_id', $tipoDocFiltro);
            })
            ->when($estadoFiltro, function ($q) use ($estadoFiltro) {
                if ($estadoFiltro === PagoFactura::ESTADO_PENDIENTE) {
                    $q->where(function ($sub) {
                        $sub->where('estado_finanzas', PagoFactura::ESTADO_PENDIENTE)
                            ->orWhereNull('estado_finanzas');
                    });
                } else {
                    $q->where('estado_finanzas', $estadoFiltro);
                }
            });

        $registros = $query
            ->orderByDesc('id_pago')
            ->paginate(20)
            ->withQueryString();

        $aniosDisponibles = DB::table('ordens')
            ->selectRaw('DISTINCT CAST(EXTRACT(YEAR FROM COALESCE(fecha_seguimiento, created_at)) AS INTEGER) as anio')
            ->whereRaw('COALESCE(fecha_seguimiento, created_at) IS NOT NULL')
            ->orderByDesc('anio')
            ->pluck('anio');
        if ($aniosDisponibles->isEmpty()) {
            $aniosDisponibles = collect([(int) date('Y')]);
        }

        $departamentos = $esGlobal
            ? Departamento::orderBy('detalle')->get()
            : Departamento::where('id', $deptoId)->get();

        $tiposDocumento    = PagoFactura::TIPOS_DOCUMENTO;
        $estadosDisponibles = PagoFactura::ESTADOS_FINANZAS;

        return view('ordenes.consulta_seguimiento', compact(
            'registros',
            'aniosDisponibles',
            'departamentos',
            'tiposDocumento',
            'estadosDisponibles',
            'esGlobal'
        ));
    }
}
