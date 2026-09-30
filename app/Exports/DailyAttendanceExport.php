<?php

namespace App\Exports;

use App\Services\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class DailyAttendanceExport implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    protected array $data;

    public function __construct(
        protected ReportService $reportService,
        protected string $date,
        protected ?int $classId = null,
        protected ?int $scheduleId = null
    ) {
        $report = $this->reportService->getDailyReport($this->date, $this->classId, $this->scheduleId);
        $this->data = $report['rows'] ?? [];
    }

    public function collection(): Collection
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return ['No', 'Nama', 'Jam Masuk', 'Status'];
    }

    public function map($row): array
    {
        $checkInTime = $row['check_in_time'] ?? '-';
        $formattedTime = $checkInTime && $checkInTime !== '-'
            ? (new \DateTime($checkInTime))->format('H:i')
            : '-';

        return [
            $row['no'] ?? '-',
            $row['name'] ?? '-',
            $formattedTime,
            $row['status'] ?? '-',
        ];
    }

    public function title(): string
    {
        return 'Daily Attendance Report';
    }
}