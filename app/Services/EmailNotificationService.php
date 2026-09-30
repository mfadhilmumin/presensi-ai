<?php

namespace App\Services;

use App\Jobs\SendAttendanceEmailJob;
use App\Models\AttendanceRecord;
use App\Models\EmailLog;
use App\Models\Student;

class EmailNotificationService
{
    /**
     * Queue attendance notification email to parent.
     */
    public function queueAttendanceNotification(
        AttendanceRecord $record,
        string $type = 'recorded'
    ): ?EmailLog {
        $student = $record->student ?? Student::find($record->student_id);

        if (! $student) {
            return null;
        }

        $parent = $student->parent;
        if (! $parent || empty($parent->email)) {
            return null;
        }

        $subject = $this->buildSubject($student, $record, $type);
        $body = $this->buildBody($student, $record, $type);

        $log = EmailLog::create([
            'student_id' => $student->id,
            'parent_id' => $parent->id,
            'recipient_email' => $parent->email,
            'subject' => $subject,
            'body' => $body,
            'type' => $type,
            'status' => 'pending',
        ]);

        // Dispatch email sending job
        SendAttendanceEmailJob::dispatch($log);

        return $log;
    }

    /**
     * Queue failure notification email to parent.
     */
    public function queueFailureNotification(
        int $studentId,
        ?int $queueId = null,
        ?string $errorMessage = null
    ): ?EmailLog {
        $student = Student::find($studentId);

        if (! $student) {
            return null;
        }

        $parent = $student->parent;
        if (! $parent || empty($parent->email)) {
            return null;
        }

        $subject = 'Presensi Gagal - ' . ($student->user->name ?? 'Siswa');
        $body = "Presensi gagal diproses. " . ($errorMessage ?? 'Silakan hubungi admin.');

        $log = EmailLog::create([
            'student_id' => $student->id,
            'parent_id' => $parent->id,
            'recipient_email' => $parent->email,
            'subject' => $subject,
            'body' => $body,
            'type' => 'failed',
            'status' => 'pending',
        ]);

        SendAttendanceEmailJob::dispatch($log);

        return $log;
    }

    /**
     * Build email subject.
     */
    protected function buildSubject(Student $student, AttendanceRecord $record, string $type): string
    {
        $studentName = $student->user->name ?? 'Siswa';
        $date = $record->attendance_date?->translatedFormat('d F Y') ?? 'Hari ini';

        return match ($type) {
            'recorded' => "Presensi {$studentName} - {$date}",
            'failed' => "Presensi Gagal - {$studentName} - {$date}",
            'late' => "Keterlambatan - {$studentName} - {$date}",
            default => "Notifikasi Presensi - {$studentName}",
        };
    }

    /**
     * Build email body.
     */
    protected function buildBody(Student $student, AttendanceRecord $record, string $type): string
    {
        $studentName = $student->user->name ?? 'Siswa';
        $className = $student->class?->name ?? 'Kelas';
        $date = $record->attendance_date?->translatedFormat('d F Y') ?? 'Hari ini';
        $checkIn = $record->check_in_at?->format('H:i') ?? '-';
        $status = $record->getStatusLabel();

        return match ($type) {
            'recorded' => "Yth. Orang Tua/Wali,\n\n"
                . "Dengan ini kami informasikan bahwa siswa {$studentName} ({$className})\n"
                . "telah melakukan presensi pada {$date} pukul {$checkIn}.\n"
                . "Status: {$status}\n\n"
                . "Terima kasih.",
            'failed' => "Yth. Orang Tua/Wali,\n\n"
                . "Dengan ini kami informasikan bahwa presensi untuk siswa {$studentName} ({$className})\n"
                . "pada {$date} gagal diproses. Silakan hubungi admin sekolah.\n\n"
                . "Terima kasih.",
            'late' => "Yth. Orang Tua/Wali,\n\n"
                . "Dengan ini kami informasikan bahwa siswa {$studentName} ({$className})\n"
                . "telat melakukan presensi pada {$date} pukul {$checkIn}.\n\n"
                . "Terima kasih.",
            default => "Notifikasi presensi untuk {$studentName} ({$className}) pada {$date}.",
        };
    }
}