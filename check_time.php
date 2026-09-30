<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AttendanceSession;

$now = now();
echo "Current time: " . $now->format('Y-m-d H:i:s') . "\n";

$sessions = AttendanceSession::all();
foreach ($sessions as $s) {
    $start = Carbon\Carbon::parse($s->start_time)->format('H:i:s');
    $end = Carbon\Carbon::parse($s->end_time)->format('H:i:s');
    $isWithin = $now->format('H:i') >= $start && $now->format('H:i') <= $end;
    echo "Session {$s->id} ({$s->name}): {$s->start_time} - {$s->end_time}, isWithin=" . ($isWithin ? 'YES' : 'NO') . "\n";
}
