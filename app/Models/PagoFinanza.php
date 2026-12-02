<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PagoFinanza extends Model
{
    use HasFactory;

    protected $table = 'pagos_finanzas';

    protected $fillable = [
        'factura_pago_id',
        'orden_id',
        'fecha_pago_factura',
        'factoring',
        'rut_factoring',
        'nombre_factoring',
        'fecha_factoring',
        'fecha_pago_banco',
        'observaciones',
        'numero_transferencia',
        'numero_nomina',
        'usuario_pago',
    ];

    protected $casts = [
        'fecha_pago_factura' => 'date',
        'factoring'          => 'boolean',
        'fecha_factoring'    => 'date',
        'fecha_pago_banco'   => 'date',
    ];

    public function factura()
    {
        return $this->belongsTo(PagoFactura::class, 'factura_pago_id', 'id_pago');
    }

    public function orden()
    {
        return $this->belongsTo(Orden::class, 'orden_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_pago');
    }
}
