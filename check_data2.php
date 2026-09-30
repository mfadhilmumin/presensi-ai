<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\FaceEmbedding;
use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Models\EmailLog;
use App\Models\AttendanceSession;
use Carbon\Carbon;

echo "=== FACE EMBEDDINGS ===\n";
$embeddings = FaceEmbedding::all();
foreach ($embeddings as $e) {
    $embType = gettype($e->embedding);
    $embSize = is_string($e->embedding) ? strlen($e->embedding) : count($e->embedding);
    echo "id={$e->id} student_id={$e->student_id} quality={$e->quality_score} is_active={$e->is_active} type=$embType size=$embSize\n";
}

echo "\n=== ATTENDANCE QUEUES ===\n";
echo "Count: " . AttendanceQueue::count() . "\n";

echo "\n=== ATTENDANCE RECORDS ===\n";
echo "Count: " . AttendanceRecord::count() . "\n";

echo "\n=== EMAIL LOGS ===\n";
echo "Count: " . EmailLog::count() . "\n";

echo "\n=== CURRENT TIME CHECK ===\n";
$now = Carbon::now();
echo "Now: " . $now->format('Y-m-d H:i:s') . "\n";
echo "Now (H:i): " . $now->format('H:i') . "\n";

$sessions = AttendanceSession::all();
foreach ($sessions as $s) {
    $start = Carbon::parse($s->start_time)->format('H:i');
    $end = Carbon::parse($s->end_time)->format('H:i');
    $isWithin = $now->format('H:i') >= $start && $now->format('H:i') <= $end;
    echo "Session {$s->id} ({$s->name}): $start - $end, isWithin=" . ($isWithin ? 'YES' : 'NO') . "\n";
}

echo "\n=== MAIL CONFIG ===\n";
$mailer = env('MAIL_MAILER');
$host = env('MAIL_HOST');
$port = env('MAIL_PORT');
$from = env('MAIL_FROM_ADDRESS');
echo "MAIL_MAILER=$mailer\n";
echo "MAIL_HOST=$host\n";
echo "MAIL_PORT=$port\n";
echo "MAIL_FROM_ADDRESS=$from\n";
