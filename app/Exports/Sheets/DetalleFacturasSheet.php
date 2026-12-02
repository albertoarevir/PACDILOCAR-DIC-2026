<?php

namespace App\Exports\Sheets;

use App\Models\PagoFactura;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DetalleFacturasSheet extends DefaultValueBinder implements
    FromCollection,
    WithTitle,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithEvents,
    WithColumnFormatting,
    WithCustomValueBinder,
    ShouldAutoSize
{
    protected Collection $facturas;

    public function __construct(Collection $facturas)
    {
        $this->facturas = $facturas;
    }

    public function title(): string
    {
        return 'DETALLE DE FACTURAS';
    }

    public function collection(): Collection
    {
        return $this->facturas;
    }

    public function headings(): array
    {
        return [
            // A. Antecedentes del proyecto y adquisición
            '1. ID Proyecto',
            '2. ID Licitación',
            '3. ID Orden de Compra',
            '4. Modalidad de Compra',
            '5. Especies o Servicios',
            // B. Antecedentes del oficio
            '6. Departamento Remitente',
            '7. Número de Oficio',
            '8. Fecha del Oficio',
            '9. Tipo de Documento',
            '10. Fecha de Última Actualización',
            '11. Usuario que Registró el Oficio',
            // C. Antecedentes de la factura
            '12. ID Factura',
            '13. Número de Factura',
            '14. RUT Proveedor',
            '15. Razón Social',
            '16. Fecha Factura',
            '17. Monto Factura',
            // D. Estado y seguimiento de Finanzas
            '18. Estado Actual de la Factura',
            '19. Fecha de Última Gestión',
            '20. Usuario de Última Gestión',
            '21. Motivo de Devolución',
            '22. Fecha de Devolución',
            '23. Cantidad de Devoluciones',
            '24. Cantidad de Revisiones',
            // E. Antecedentes del pago
            '25. Fecha de Pago de Factura',
            '26. Factoring (SI/NO)',
            '27. RUT Factoring',
            '28. Nombre Factoring',
            '29. Fecha Factoring',
            '30. Fecha Pago Banco',
            '31. Observaciones del Pago',
            '32. Monto Pagado',
            '33. Monto Pendiente de Pago',
        ];
    }

    public function map($f): array
    {
        /** @var PagoFactura $f */
        $pac        = $f->pac;
        $licitacion = $f->licitacion;
        $orden      = $f->orden;
        $pago       = $f->pagoFinanza;
        $estado     = $f->estado_finanzas ?: PagoFactura::ESTADO_PENDIENTE;

        $idProyecto = $f->id_proyecto ? str_pad((string) $f->id_proyecto, 4, '0', STR_PAD_LEFT) : '';
        $idLicitacion = $licitacion?->numero ?? ($f->id_licitacion ? (string) $f->id_licitacion : '');
        $idOrdenCompra = $orden?->numero ?? ($f->id_orden_compra ? (string) $f->id_orden_compra : '');
        $modalidadCompra = $licitacion?->modalidad ?? $orden?->modalidad ?? '';

        $especieNombre = '';
        if ($pac) {
            $especieRel = $pac->getRelationValue('especie');
            $especieNombre = $especieRel?->detalle ?? ($pac->getAttributeValue('especie') ?? '');
        }

        $tieneFactura = !empty($f->numero_factura) || (float) $f->monto_factura > 0;
        $montoFactura = $tieneFactura ? (float) $f->monto_factura : null;

        $cantDevoluciones = $f->seguimientos->where('estado_nuevo', PagoFactura::ESTADO_DEVUELTO)->count();
        $cantRevisiones   = $f->seguimientos->where('estado_nuevo', PagoFactura::ESTADO_REVISADO)->count();

        $estaPagada = ($estado === PagoFactura::ESTADO_PAGADO);
        $montoPagado = $tieneFactura ? ($estaPagada ? (float) $f->monto_factura : 0.0) : null;
        $montoPendiente = $tieneFactura ? ($estaPagada ? 0.0 : (float) $f->monto_factura) : null;

        return [
            // A. Antecedentes del proyecto y adquisición
            $idProyecto,
            (string) $idLicitacion,
            (string) $idOrdenCompra,
            (string) $modalidadCompra,
            (string) $especieNombre,
            // B. Antecedentes del oficio
            (string) ($pac?->departamento?->detalle ?? ''),
            (string) ($f->numero_oficio ?? ''),
            $f->fecha_oficio ? Carbon::parse($f->fecha_oficio)->format('d-m-Y') : '',
            (string) $f->tipo_documento_nombre,
            $f->updated_at ? Carbon::parse($f->updated_at)->format('d-m-Y H:i') : '',
            (string) ($f->usuarioRegistro?->name ?? ''),
            // C. Antecedentes de la factura
            $f->id_pago ? (int) $f->id_pago : null,
            (string) ($f->numero_factura ?? ''),
            (string) ($f->rut_proveedor ?? ''),
            (string) ($f->razon_social ?? ''),
            $f->fecha_factura ? Carbon::parse($f->fecha_factura)->format('d-m-Y') : '',
            $montoFactura,
            // D. Estado y seguimiento de Finanzas
            (string) $f->estado_finanzas_label,
            $f->fecha_ultima_gestion ? Carbon::parse($f->fecha_ultima_gestion)->format('d-m-Y H:i') : '',
            (string) ($f->usuarioUltimaGestion?->name ?? ''),
            (string) ($f->motivo_devolucion ?? ''),
            $f->fecha_devolucion ? Carbon::parse($f->fecha_devolucion)->format('d-m-Y H:i') : '',
            (int) $cantDevoluciones,
            (int) $cantRevisiones,
            // E. Antecedentes del pago
            $pago && $pago->fecha_pago_factura ? Carbon::parse($pago->fecha_pago_factura)->format('d-m-Y') : '',
            $pago ? ($pago->factoring ? 'SI' : 'NO') : '',
            $pago ? (string) ($pago->rut_factoring ?? '') : '',
            $pago ? (string) ($pago->nombre_factoring ?? '') : '',
            $pago && $pago->fecha_factoring ? Carbon::parse($pago->fecha_factoring)->format('d-m-Y') : '',
            $pago && $pago->fecha_pago_banco ? Carbon::parse($pago->fecha_pago_banco)->format('d-m-Y') : '',
            $pago ? (string) ($pago->observaciones ?? '') : '',
            $montoPagado,
            $montoPendiente,
        ];
    }

    /**
     * Conserva ceros iniciales, RUTs y números de documentos como texto,
     * manteniendo int/float como valores numéricos reales en Excel.
     */
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
            return true;
        }

        if ($value === null || $value === '') {
            $cell->setValueExplicit('', DataType::TYPE_STRING);
            return true;
        }

        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        return [
            'Q'  => '#,##0',
            'AF' => '#,##0',
            'AG' => '#,##0',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size'  => 10,
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1A3B6E'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $dimension = $sheet->calculateWorksheetDimension();

                $sheet->freezePane('A2');
                $sheet->setAutoFilter($dimension);
                $sheet->getRowDimension(1)->setRowHeight(24);

                $sheet->getStyle($dimension)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => 'D0D7DE'],
                        ],
                    ],
                ]);
            },
        ];
    }
}
