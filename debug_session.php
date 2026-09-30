<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Student;
use App\Models\AttendanceSession;
use Carbon\Carbon;

$now = Carbon::now();
echo "Current time (H:i:s): {$now->format('H:i:s')}\n\n";

$student = Student::where('nis', '9999999')->first();
if ($student) {
    $classId = $student->class_id;
    echo "Student class_id: {$classId}\n";

    $all = AttendanceSession::all();
    echo "\nAll sessions:\n";
    foreach ($all as $s) {
        $start = Carbon::parse($s->start_time)->format('H:i:s');
        $end = Carbon::parse($s->end_time)->format('H:i:s');
        $rawCheck = $now->format('H:i') >= $start && $now->format('H:i') <= $end;
        echo "  id={$s->id} name={$s->name} type={$s->type} class_id=" . ($s->class_id ?? 'NULL') . " start={$start} end={$end} is_active={$s->is_active} within=" . ($rawCheck ? 'Y' : 'N') . "\n";
    }

    echo "\nQuery with forClass({$classId}) and time check:\n";
    $query = AttendanceSession::active()->forClass($classId);
    $results = $query->get();
    foreach ($results as $r) {
        echo "  Found: id={$r->id} name={$r->name} class_id=" . ($r->class_id ?? 'NULL') . "\n";
    }

    echo "\nRaw SQL time check:\n";
    $rawNow = $now->format('H:i:s');
    $sql = AttendanceSession::active()
        ->forClass($classId)
        ->whereRaw("start_time <= CAST(? AS time) AND end_time >= CAST(? AS time)", [$rawNow, $rawNow])
        ->get();
    foreach ($sql as $r) {
        echo "  SQL Found: id={$r->id} name={$r->name}\n";
    }
}
