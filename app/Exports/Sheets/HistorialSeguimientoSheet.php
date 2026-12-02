<?php

namespace App\Exports\Sheets;

use App\Models\PagoFactura;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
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
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HistorialSeguimientoSheet extends DefaultValueBinder implements
    FromCollection,
    WithTitle,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithEvents,
    WithCustomValueBinder,
    ShouldAutoSize
{
    protected Collection $movimientos;

    public function __construct(Collection $facturas)
    {
        $lista = collect();
        foreach ($facturas as $factura) {
            $ordenados = $factura->seguimientos->sortBy(function ($s) {
                $fecha = $s->fecha_movimiento ? Carbon::parse($s->fecha_movimiento)->format('Y-m-d H:i:s') : '';
                return $fecha . '_' . str_pad((string) $s->id, 10, '0', STR_PAD_LEFT);
            });
            foreach ($ordenados as $seg) {
                $lista->push([
                    'factura'     => $factura,
                    'seguimiento' => $seg,
                ]);
            }
        }
        $this->movimientos = $lista;
    }

    public function title(): string
    {
        return 'HISTORIAL DE SEGUIMIENTO';
    }

    public function collection(): Collection
    {
        return $this->movimientos;
    }

    public function headings(): array
    {
        return [
            '1. ID Proyecto',
            '2. Número de Oficio',
            '3. Departamento Remitente',
            '4. ID Factura',
            '5. Número de Factura',
            '6. ID Movimiento',
            '7. Estado Anterior',
            '8. Estado Nuevo',
            '9. Motivo',
            '10. Observaciones',
            '11. Fecha y Hora del Movimiento',
            '12. Usuario Responsable',
        ];
    }

    public function map($item): array
    {
        /** @var PagoFactura $f */
        $f = $item['factura'];
        $s = $item['seguimiento'];

        $idProyecto = $f->id_proyecto ? str_pad((string) $f->id_proyecto, 4, '0', STR_PAD_LEFT) : '';
        $estAnterior = $s->estado_anterior ? (PagoFactura::ESTADOS_FINANZAS[$s->estado_anterior] ?? $s->estado_anterior) : '';
        $estNuevo = $s->estado_nuevo ? (PagoFactura::ESTADOS_FINANZAS[$s->estado_nuevo] ?? $s->estado_nuevo) : '';

        return [
            $idProyecto,
            (string) ($f->numero_oficio ?? ''),
            (string) ($f->pac?->departamento?->detalle ?? ''),
            $f->id_pago ? (int) $f->id_pago : null,
            (string) ($f->numero_factura ?? ''),
            $s->id ? (int) $s->id : null,
            (string) $estAnterior,
            (string) $estNuevo,
            (string) ($s->motivo ?? ''),
            (string) ($s->observaciones ?? ''),
            $s->fecha_movimiento ? Carbon::parse($s->fecha_movimiento)->format('d-m-Y H:i') : '',
            (string) ($s->usuario?->name ?? ''),
        ];
    }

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
