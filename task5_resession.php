<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AttendanceSession;
use Carbon\Carbon;

$now = Carbon::now();
echo "Updating sessions at: {$now->format('Y-m-d H:i:s')}\n";

$s1 = AttendanceSession::find(1);
if ($s1) {
    $s1->update([
        'start_time' => $now->copy()->subMinutes(30)->format('Y-m-d H:i:s'),
        'end_time' => $now->copy()->addMinutes(60)->format('Y-m-d H:i:s'),
        'is_active' => true,
    ]);
    echo "Session 1: {$s1->start_time} - {$s1->end_time}\n";
}

$s3 = AttendanceSession::find(3);
if ($s3) {
    $s3->update([
        'start_time' => $now->copy()->subMinutes(25)->format('Y-m-d H:i:s'),
        'end_time' => $now->copy()->addMinutes(65)->format('Y-m-d H:i:s'),
        'is_active' => true,
    ]);
    echo "Session 3: {$s3->start_time} - {$s3->end_time}\n";
}

// Verify
$student = Student::where('nis', '9999999')->first();
if ($student) {
    $classId = $student->class_id;
    $activeSession = AttendanceSession::active()
        ->forClass($classId)
        ->whereRaw("start_time <= CAST(? AS time) AND end_time >= CAST(? AS time)", [$now->format('H:i:s'), $now->format('H:i:s')])
        ->first();
    if ($activeSession) {
        echo "GET /api/v1/student/session would return: Session id={$activeSession->id} name={$activeSession->name}\n";
    } else {
        echo "FAIL: No active session\n";
    }
}
