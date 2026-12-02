<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeguimientoFactura extends Model
{
    use HasFactory;

    protected $table = 'seguimiento_facturas';

    protected $fillable = [
        'factura_pago_id',
        'orden_id',
        'estado_anterior',
        'estado_nuevo',
        'motivo',
        'observaciones',
        'fecha_movimiento',
        'usuario_id',
    ];

    protected $casts = [
        'fecha_movimiento' => 'datetime',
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
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
