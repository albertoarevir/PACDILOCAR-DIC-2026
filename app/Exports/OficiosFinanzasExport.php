<?php

namespace App\Exports;

use App\Exports\Sheets\DetalleFacturasSheet;
use App\Exports\Sheets\HistorialSeguimientoSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class OficiosFinanzasExport implements WithMultipleSheets
{
    protected Collection $facturas;

    public function __construct(Collection $facturas)
    {
        $this->facturas = $facturas;
    }

    public function sheets(): array
    {
        return [
            new DetalleFacturasSheet($this->facturas),
            new HistorialSeguimientoSheet($this->facturas),
        ];
    }
}
