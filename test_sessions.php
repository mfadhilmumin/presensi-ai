<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\AttendanceSession;

$sessions = AttendanceSession::with('class')->latest()->get();
echo "Total sessions: " . $sessions->count() . PHP_EOL;
echo "First 3:" . PHP_EOL;
foreach ($sessions->take(3) as $s) {
    echo " - " . $s->name . " (class: " . ($s->class?->name ?? 'none') . ")" . PHP_EOL;
}