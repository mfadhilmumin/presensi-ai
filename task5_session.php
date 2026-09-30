<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AttendanceSession;
use Carbon\Carbon;

echo "=== TASK 5: Prepare Attendance Session ===\n";

$now = Carbon::now();
echo "Current time: {$now->format('Y-m-d H:i:s')}\n\n";

// Check all sessions
$sessions = AttendanceSession::all();
echo "Existing sessions:\n";
foreach ($sessions as $s) {
    $start = Carbon::parse($s->start_time)->format('H:i');
    $end = Carbon::parse($s->end_time)->format('H:i');
    $isWithin = $now->format('H:i') >= $start && $now->format('H:i') <= $end;
    echo "  id={$s->id} name={$s->name} type={$s->type} class_id=" . ($s->class_id ?? 'global') . " start={$s->start_time} end={$s->end_time} active={$s->is_active} within=" . ($isWithin ? 'Y' : 'N') . "\n";
}

echo "\nUpdating sessions for demo window...\n";

// Update session 1 (global check-in) to be active now
$s1 = AttendanceSession::find(1);
if ($s1) {
    $s1->update([
        'start_time' => $now->copy()->subMinutes(30)->format('Y-m-d H:i:s'),
        'end_time' => $now->copy()->addMinutes(60)->format('Y-m-d H:i:s'),
        'is_active' => true,
    ]);
    echo "Session 1 (Presensi Pagi): {$s1->start_time} - {$s1->end_time} (ACTIVE)\n";
}

// Update session 3 (class check-in for XII IPA 1) to be active now
$s3 = AttendanceSession::find(3);
if ($s3) {
    $s3->update([
        'start_time' => $now->copy()->subMinutes(25)->format('Y-m-d H:i:s'),
        'end_time' => $now->copy()->addMinutes(65)->format('Y-m-d H:i:s'),
        'is_active' => true,
    ]);
    echo "Session 3 (Presensi Pagi - XII IPA 1): {$s3->start_time} - {$s3->end_time} (ACTIVE)\n";
}

echo "\nVerification - GET /api/v1/student/session simulation:\n";
$student = \App\Models\Student::find(13); // Demo Student
if ($student) {
    echo "Student: id={$student->id} nis={$student->nis} class_id={$student->class_id}\n";
    $classId = $student->class_id;
    $activeSessions = AttendanceSession::active()
        ->forClass($classId)
        ->orderBy('start_time')
        ->get();
    foreach ($activeSessions as $s) {
        $isWithin = $s->isWithinSession();
        echo "  Session: id={$s->id} name={$s->name} type={$s->type} isWithin=" . ($isWithin ? 'Y' : 'N') . "\n";
    }
    $found = false;
    foreach ($activeSessions as $s) {
        if ($s->isWithinSession()) {
            $found = true;
            break;
        }
    }
    echo "GET /api/v1/student/session would return: " . ($found ? "ACTIVE SESSION" : "null (no active session)") . "\n";
}
