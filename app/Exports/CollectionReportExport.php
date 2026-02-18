<?php

namespace App\Exports;

use App\Models\VehicleMaster;
use App\Models\User;
use App\Models\VehicleTypeMaster;
use App\Models\ParkingLog;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CollectionReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle, WithEvents
{
    protected $filters;

    public function __construct($filters)
    {
        $this->filters = $filters;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
{
    $query = ParkingLog::with('vehicleMaster')
        ->where('status', 0);

    if (!empty($this->filters['vehicle_id'])) {
        $query->where('vehicle_id', $this->filters['vehicle_id']);
    }

    if (!empty($this->filters['from_date']) && !empty($this->filters['to_date'])) {
        $query->whereBetween('in_time', [
            $this->filters['from_date'] . ' 00:00:00',
            $this->filters['to_date'] . ' 23:59:59'
        ]);
    }

    return $query->orderBy('in_time', 'desc')->get();
}

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            ['Filling Report'], // Title row
            [], // Empty row for spacing
            [ // Column headers
                'S.No',
                'Vehicle No',
                'In Datetime',
                'Out Datetime',
                'Amount',
                'Vehicle Type'
            ]
        ];
    }

    /**
     * @param ParkingLog $collection
     * @return array
     */
    public function map($collection): array
    {
        static $index = 0;
        $index++;

        return [
            $index,
            $collection->VehicleMaster->vehicle_no ?? 'N/A',
            $collection->in_time 
            ? $collection->in_time->format('d-m-Y H:i')
            : 'N/A',

            $collection->out_time 
            ? $collection->out_time->format('d-m-Y H:i')
            : 'N/A',
            number_format($collection->amount, 2),
            $collection->vehicle_type ?? 'N/A'

        ];
    }

    /**
     * @return string
     */
    public function title(): string
    {
        return 'Collection Report';
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Title row styling (row 1)
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 16,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '2C5F2D']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ]
            ],
            // Column headers styling (row 3)
            3 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ]
            ],
        ];
    }

    /**
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                // Merge cells for title row
                $event->sheet->mergeCells('A1:F1');

                // Set row height for title
                $event->sheet->getDelegate()->getRowDimension(1)->setRowHeight(30);

                // Set row height for header
                $event->sheet->getDelegate()->getRowDimension(3)->setRowHeight(25);

                // Add border to all data cells
                $highestRow = $event->sheet->getDelegate()->getHighestRow();
                $highestColumn = $event->sheet->getDelegate()->getHighestColumn();

                $event->sheet->getDelegate()->getStyle('A3:' . $highestColumn . $highestRow)
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            },
        ];
    }
}
