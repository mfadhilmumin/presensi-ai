<?php

namespace App\Jobs;

use App\Mail\AttendanceNotificationMailable;
use App\Models\EmailLog;
use App\Models\Student;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendAttendanceEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public EmailLog $emailLog
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $log = $this->emailLog->fresh();

        if (! $log) {
            return;
        }

        if ($log->status === 'sent') {
            return;
        }

        try {
            $log->update(['status' => 'sending']);

            $student = $log->student ?? Student::find($log->student_id);

            if (! $student) {
                $log->markFailed('Student not found.');
                return;
            }

            $mail = new AttendanceNotificationMailable($student, $log);

            Mail::to($log->recipient_email)->send($mail);

            $log->markSent();

        } catch (\Throwable $e) {
            $log->markFailed($e->getMessage());

            if ($this->attempts() < $this->tries) {
                throw $e;
            }
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Throwable $exception): void
    {
        $log = $this->emailLog->fresh();
        if ($log) {
            $log->markFailed($exception?->getMessage() ?? 'Email job failed permanently.');
        }
    }
}