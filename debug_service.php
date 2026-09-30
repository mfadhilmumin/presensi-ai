<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Student;
use App\Services\AttendanceSessionService;
use Carbon\Carbon;

$now = Carbon::now();
echo "Current time: {$now->format('H:i:s')}\n\n";

$student = Student::where('nis', '9999999')->first();
if ($student) {
    echo "Student: id={$student->id} class_id={$student->class_id}\n";

    $service = new AttendanceSessionService();
    $session = $service->getActiveSessionForStudent($student);

    if ($session) {
        echo "PASS: Active session found via service\n";
        echo "  Session: id={$session->id} name={$session->name} type={$session->type}\n";
        echo "  Start: {$session->start_time} End: {$session->end_time}\n";
    } else {
        echo "FAIL: No active session via service\n";
        echo "Debug - All sessions for class:\n";
        $all = \App\Models\AttendanceSession::active()->forClass($student->class_id)->get();
        foreach ($all as $s) {
            echo "  Session {$s->id}: {$s->name} start={$s->start_time} end={$s->end_time} isWithin=" . ($s->isWithinSession() ? 'Y' : 'N') . "\n";
        }
    }
}
