<?php

namespace App\Exports;

use App\Services\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class WeeklyAttendanceExport implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    protected array $data;

    public function __construct(
        protected ReportService $reportService,
        protected string $startDate,
        protected string $endDate,
        protected ?int $classId = null,
        protected ?int $scheduleId = null
    ) {
        $report = $this->reportService->getWeeklyReport($this->startDate, $this->endDate, $this->classId, $this->scheduleId);
        $this->data = $report['rows'] ?? [];
    }

    public function collection(): Collection
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
            'Minggu',
            'Total Hadir',
            'Total Telat',
            'Total Sakit',
            'Total Izin',
            'Total Alpa',
        ];
    }

    public function map($row): array
    {
        $dayKeys = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
        $totals = $row['total'] ?? [];

        return [
            $row['no'] ?? '-',
            $row['name'] ?? '-',
            $row['senin'] ?? '-',
            $row['selasa'] ?? '-',
            $row['rabu'] ?? '-',
            $row['kamis'] ?? '-',
            $row['jumat'] ?? '-',
            $row['sabtu'] ?? '-',
            $row['minggu'] ?? '-',
            $totals['hadir'] ?? 0,
            $totals['terlambat'] ?? 0,
            $totals['sakit'] ?? 0,
            $totals['izin'] ?? 0,
            $totals['alpa'] ?? 0,
        ];
    }

    public function title(): string
    {
        return 'Weekly Attendance Report';
    }
}