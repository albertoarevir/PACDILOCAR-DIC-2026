<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PagoFactura extends Model
{
    use HasFactory;

    protected $table = 'pago_facturas';
    protected $primaryKey = 'id_pago';

    /**
     * Catálogo de Tipos de Documento (se almacena solo el ID en tipo_documento_id).
     */
    public const TIPOS_DOCUMENTO = [
        1 => 'Factura',
        2 => 'Carta de Crédito',
        3 => 'Pago Impuesto',
        4 => 'Gasto Bancario',
        5 => 'Gastos Comunes',
    ];

    /**
     * Estados financieros administrados individualmente por factura en Finanzas L.8.
     */
    public const ESTADO_PENDIENTE        = 'PENDIENTE DE REVISION';
    public const ESTADO_REVISADO         = 'REVISADO SIN OBSERVACIONES';
    public const ESTADO_REVISADO_OBS     = 'REVISADO CON OBSERVACIONES';
    public const ESTADO_DEVUELTO         = 'DEVUELTO ANTECEDENTES';
    public const ESTADO_DEVUELTO_RIESGOS = 'DEVUELTO OFICINA RIESGOS';
    public const ESTADO_PAGO_RECHAZADO   = 'PAGO RECHAZADO';
    public const ESTADO_PAGADO           = 'PAGADO';

    public const ESTADOS_FINANZAS = [
        self::ESTADO_PENDIENTE        => 'Pendiente de Revisión',
        self::ESTADO_REVISADO         => 'Revisado sin observaciones',
        self::ESTADO_REVISADO_OBS     => 'Revisado con observaciones',
        self::ESTADO_DEVUELTO         => 'Devolver antecedentes Depto.',
        self::ESTADO_DEVUELTO_RIESGOS => 'Devolver Of. de Riesgos',
        self::ESTADO_PAGO_RECHAZADO   => 'Pago Rechazado',
        self::ESTADO_PAGADO           => 'Pagada',
    ];

    protected $fillable = [
        'id_proyecto',
        'id_licitacion',
        'id_orden_compra',
        'numero_oficio',
        'fecha_oficio',
        'tipo_documento_id',
        'rut_proveedor',
        'razon_social',
        'numero_factura',
        'fecha_factura',
        'monto_factura',
        'usuario_registro',
        'estado_finanzas',
        'motivo_devolucion',
        'fecha_devolucion',
        'fecha_ultima_gestion',
        'usuario_ultima_gestion',
        'factura_anulada',
        'reemplaza_id_pago',
    ];

    protected $casts = [
        'fecha_oficio'         => 'date',
        'fecha_factura'        => 'date',
        'fecha_devolucion'     => 'datetime',
        'fecha_ultima_gestion' => 'datetime',
        'tipo_documento_id'    => 'integer',
        'monto_factura'        => 'float',
        'factura_anulada'      => 'boolean',
    ];

    /**
     * Obtiene la descripción del tipo de documento a partir de su ID.
     */
    public function getTipoDocumentoNombreAttribute(): string
    {
        return self::TIPOS_DOCUMENTO[$this->tipo_documento_id] ?? 'Desconocido';
    }

    /**
     * Obtiene la etiqueta legible del estado en Finanzas.
     */
    public function getEstadoFinanzasLabelAttribute(): string
    {
        $estado = $this->estado_finanzas ?: self::ESTADO_PENDIENTE;
        return self::ESTADOS_FINANZAS[$estado] ?? $estado;
    }

    /**
     * Normaliza el RUT del proveedor: sin puntos y con guion (ej: 76123456-K).
     */
    public static function normalizarRutConGuion(?string $rut): string
    {
        $limpio = strtoupper(preg_replace('/[^0-9kK]/', '', (string) $rut));
        if (strlen($limpio) < 2) {
            return $limpio;
        }
        return substr($limpio, 0, -1) . '-' . substr($limpio, -1);
    }

    public function pac()
    {
        return $this->belongsTo(Pac::class, 'id_proyecto');
    }

    public function licitacion()
    {
        return $this->belongsTo(Modalidad::class, 'id_licitacion');
    }

    public function orden()
    {
        return $this->belongsTo(Orden::class, 'id_orden_compra');
    }

    public function usuarioRegistro()
    {
        return $this->belongsTo(User::class, 'usuario_registro');
    }

    public function usuarioUltimaGestion()
    {
        return $this->belongsTo(User::class, 'usuario_ultima_gestion');
    }

    public function pagoFinanza()
    {
        return $this->hasOne(PagoFinanza::class, 'factura_pago_id', 'id_pago');
    }

    public function seguimientos()
    {
        return $this->hasMany(SeguimientoFactura::class, 'factura_pago_id', 'id_pago')
            ->orderBy('fecha_movimiento', 'desc')
            ->orderBy('id', 'desc');
    }

    public function facturaReemplazada()
    {
        return $this->belongsTo(PagoFactura::class, 'reemplaza_id_pago', 'id_pago');
    }

    public function facturasReemplazo()
    {
        return $this->hasMany(PagoFactura::class, 'reemplaza_id_pago', 'id_pago');
    }
}
