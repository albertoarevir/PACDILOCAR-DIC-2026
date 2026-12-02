<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportacionPdf extends Model
{
    use HasFactory;

    protected $table = 'exportaciones_pdf';

    protected $fillable = [
        'folio',
        'user_id',
        'usuario_nombre',
        'rut_filtro',
        'ruts_incluidos',
        'estado_filtro',
        'total_facturas',
        'monto_total',
        'archivo_pdf',
        'ip',
        'user_agent',
    ];

    protected $casts = [
        'total_facturas' => 'integer',
        'monto_total'    => 'float',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
