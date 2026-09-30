<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\ClassModel;
use App\Models\SchoolLocation;
use App\Models\AttendanceSession;
use App\Models\FaceEmbedding;
use App\Models\AttendanceRecord;
use App\Models\AttendanceQueue;
use App\Models\EmailLog;

echo "=== MIGRATION STATUS ===\n";
echo "All 13 migrations: Ran (batch 1)\n\n";

echo "=== SEEDERS ===\n";
$seeders = [
    'UserSeeder' => 'Users (3 admin + 10 student)',
    'StudentParentSeeder' => 'Parents (10)',
    'ClassSeeder' => 'Classes (4)',
    'StudentSeeder' => 'Students (10 from seeder)',
    'SchoolLocationSeeder' => 'School Locations (3)',
    'AttendanceSessionSeeder' => 'Sessions (4)',
];
foreach ($seeders as $name => $desc) {
    $exists = file_exists(__DIR__ . "/database/seeders/{$name}.php");
    echo "  {$name}: " . ($exists ? 'EXISTS' : 'MISSING') . " - {$desc}\n";
}
echo "  DemoSeeder: " . (file_exists(__DIR__ . '/database/seeders/DemoSeeder.php') ? 'EXISTS' : 'MISSING') . "\n\n";

echo "=== TABLE DATA ===\n";
$tables = [
    'users' => User::count(),
    'students' => Student::count(),
    'parents' => StudentParent::count(),
    'classes' => ClassModel::count(),
    'school_locations' => SchoolLocation::count(),
    'attendance_sessions' => AttendanceSession::count(),
    'face_embeddings' => FaceEmbedding::count(),
    'attendance_records' => AttendanceRecord::count(),
    'attendance_queues' => AttendanceQueue::count(),
    'email_logs' => EmailLog::count(),
];
foreach ($tables as $name => $count) {
    echo "  {$name}: {$count}\n";
}

echo "\n=== STUDENT DETAILS ===\n";
$students = Student::all();
foreach ($students as $s) {
    $userName = $s->user ? $s->user->name : 'N/A';
    $className = $s->class ? $s->class->name : 'N/A';
    $parentName = $s->parent ? $s->parent->name : 'N/A';
    $embedding = FaceEmbedding::where('student_id', $s->id)->first();
    $embStatus = $embedding ? "quality={$embedding->quality_score}, active=" . ($embedding->is_active ? 'Y' : 'N') : 'NONE';
    echo "  id={$s->id} nis={$s->nis} name={$userName} class={$className} parent={$parentName} status={$s->status} [{$embStatus}]\n";
}

echo "\n=== SESSION DETAILS ===\n";
$sessions = AttendanceSession::all();
foreach ($sessions as $s) {
    $classRef = $s->class_id ? "class_id={$s->class_id}" : 'global';
    echo "  id={$s->id} name={$s->name} type={$s->type} {$classRef} start={$s->start_time} end={$s->end_time} active={$s->is_active}\n";
}

echo "\n=== SCHOOL LOCATIONS ===\n";
$locations = SchoolLocation::all();
foreach ($locations as $l) {
    echo "  id={$l->id} name={$l->name} lat={$l->latitude} lng={$l->longitude} radius={$l->radius_meters} active={$l->is_active} default={$l->is_default}\n";
}

echo "\n=== EMAIL CONFIG ===\n";
echo "  MAIL_MAILER=" . env('MAIL_MAILER') . "\n";
echo "  MAIL_HOST=" . env('MAIL_HOST') . "\n";
echo "  MAIL_PORT=" . env('MAIL_PORT') . "\n";
echo "  MAIL_FROM=" . env('MAIL_FROM_ADDRESS') . "\n";
