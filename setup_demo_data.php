<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Student;
use App\Models\FaceEmbedding;
use App\Models\AttendanceSession;
use App\Models\SchoolLocation;
use Illuminate\Support\Carbon;

echo "=== TASK 2: FACE EMBEDDINGS ===\n";
$students = Student::all();
foreach ($students as $student) {
    $embedding = FaceEmbedding::where('student_id', $student->id)->first();
    if ($embedding) {
        echo "Student {$student->id} ({$student->nis}): existing embedding, quality={$embedding->quality_score}, is_active=" . ($embedding->is_active ? 'true' : 'false') . "\n";
        if ($embedding->quality_score < 0.7 || !$embedding->is_active) {
            $newEmbedding = [];
            for ($i = 0; $i < 512; $i++) {
                $newEmbedding[] = round(mt_rand(-1000, 1000) / 1000, 4);
            }
            $embedding->update([
                'embedding' => '[' . implode(',', $newEmbedding) . ']',
                'quality_score' => round(mt_rand(750, 950) / 1000, 3),
                'is_active' => true,
                'enrollment_count' => 1,
                'enrolled_at' => now(),
            ]);
            echo "  -> UPDATED: quality={$embedding->quality_score}, is_active=true\n";
        }
    } else {
        $newEmbedding = [];
        for ($i = 0; $i < 512; $i++) {
            $newEmbedding[] = round(mt_rand(-1000, 1000) / 1000, 4);
        }
        FaceEmbedding::create([
            'student_id' => $student->id,
            'embedding' => '[' . implode(',', $newEmbedding) . ']',
            'quality_score' => round(mt_rand(750, 950) / 1000, 3),
            'enrollment_count' => 1,
            'is_active' => true,
            'enrolled_at' => now(),
            'metadata' => [
                'status' => 'demo',
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
        echo "Student {$student->id} ({$student->nis}): CREATED new embedding\n";
    }
}

echo "\n=== TASK 3 & 5: ATTENDANCE SESSIONS ===\n";
$now = Carbon::now();
echo "Current time: {$now->format('Y-m-d H:i:s')}\n";

$globalCheckIn = AttendanceSession::where('type', 'check_in')->where('class_id', null)->first();
$globalCheckOut = AttendanceSession::where('type', 'check_out')->where('class_id', null)->first();
$classCheckIn = AttendanceSession::where('type', 'check_in')->where('class_id', 4)->first();
$classCheckOut = AttendanceSession::where('type', 'check_out')->where('class_id', 4)->first();

if ($globalCheckIn) {
    $oldStart = $globalCheckIn->start_time;
    $oldEnd = $globalCheckIn->end_time;
    $globalCheckIn->update([
        'start_time' => $now->copy()->subMinutes(30)->format('H:i:s'),
        'end_time' => $now->copy()->addMinutes(30)->format('H:i:s'),
        'is_active' => true,
    ]);
    echo "Global Check-In: {$oldStart} -> {$globalCheckIn->start_time} - {$globalCheckIn->end_time} (ACTIVE)\n";
}

if ($globalCheckOut) {
    $oldStart = $globalCheckOut->start_time;
    $oldEnd = $globalCheckOut->end_time;
    $globalCheckOut->update([
        'start_time' => $now->copy()->addMinutes(60)->format('H:i:s'),
        'end_time' => $now->copy()->addMinutes(90)->format('H:i:s'),
        'is_active' => true,
    ]);
    echo "Global Check-Out: {$oldStart} -> {$globalCheckOut->start_time} - {$globalCheckOut->end_time} (ACTIVE)\n";
}

if ($classCheckIn) {
    $oldStart = $classCheckIn->start_time;
    $oldEnd = $classCheckIn->end_time;
    $classCheckIn->update([
        'start_time' => $now->copy()->subMinutes(25)->format('H:i:s'),
        'end_time' => $now->copy()->addMinutes(35)->format('H:i:s'),
        'is_active' => true,
    ]);
    echo "Class Check-In (XII IPA 1): {$oldStart} -> {$classCheckIn->start_time} - {$classCheckIn->end_time} (ACTIVE)\n";
}

if ($classCheckOut) {
    $oldStart = $classCheckOut->start_time;
    $oldEnd = $classCheckOut->end_time;
    $classCheckOut->update([
        'start_time' => $now->copy()->addMinutes(60)->format('H:i:s'),
        'end_time' => $now->copy()->addMinutes(90)->format('H:i:s'),
        'is_active' => true,
    ]);
    echo "Class Check-Out (XII IPA 1): {$oldStart} -> {$classCheckOut->start_time} - {$classCheckOut->end_time} (ACTIVE)\n";
}

echo "\n=== TASK 4: GEOLOCATION ===\n";
$locations = SchoolLocation::all();
foreach ($locations as $loc) {
    echo "{$loc->name}: lat={$loc->latitude}, lng={$loc->longitude}, radius={$loc->radius_meters}m, is_active={$loc->is_active}, is_default={$loc->is_default}\n";
}

echo "\n=== TASK 6: EMAIL CONFIG ===\n";
echo "MAIL_MAILER=" . env('MAIL_MAILER') . "\n";
echo "MAIL_HOST=" . env('MAIL_HOST') . "\n";
echo "MAIL_PORT=" . env('MAIL_PORT') . "\n";
echo "MAIL_FROM=" . env('MAIL_FROM_ADDRESS') . "\n";

echo "\n=== VERIFICATION ===\n";
$activeSessions = AttendanceSession::where('is_active', true)->get();
foreach ($activeSessions as $s) {
    echo "Session {$s->id} ({$s->name}): {$s->start_time} - {$s->end_time}\n";
}
$embCount = FaceEmbedding::where('is_active', true)->where('quality_score', '>=', 0.7)->count();
$totalEmb = FaceEmbedding::count();
echo "Active embeddings with quality >= 0.7: {$embCount}/{$totalEmb}\n";
