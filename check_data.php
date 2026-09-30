<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Student;
use App\Models\ClassModel;
use App\Models\StudentParent;
use App\Models\SchoolLocation;
use App\Models\AttendanceSession;
use App\Models\FaceEmbedding;
use App\Models\AttendanceRecord;
use App\Models\AttendanceQueue;
use App\Models\EmailLog;

echo "=== USERS ===\n";
$users = User::all();
foreach ($users as $u) {
    $className = $u->class ? $u->class->name : 'N/A';
    echo "id={$u->id} name={$u->name} email={$u->email} role={$u->role} class=$className\n";
}

echo "\n=== STUDENTS ===\n";
$students = Student::all();
foreach ($students as $s) {
    $userName = $s->user ? $s->user->name : 'N/A';
    echo "id={$s->id} nis={$s->nis} name=$userName class_id={$s->class_id} parent_id={$s->parent_id} status={$s->status}\n";
}

echo "\n=== CLASSES ===\n";
$classes = ClassModel::all();
foreach ($classes as $c) {
    echo "id={$c->id} name={$c->name} grade={$c->grade} major={$c->major}\n";
}

echo "\n=== PARENTS ===\n";
$parents = StudentParent::all();
foreach ($parents as $p) {
    echo "id={$p->id} name={$p->name} email={$p->email} phone={$p->phone}\n";
}

echo "\n=== SCHOOL LOCATIONS ===\n";
$locations = SchoolLocation::all();
foreach ($locations as $l) {
    echo "id={$l->id} name={$l->name} lat={$l->latitude} lng={$l->longitude} radius={$l->radius_meters} is_active={$l->is_active} is_default={$l->is_default}\n";
}

echo "\n=== ATTENDANCE SESSIONS ===\n";
$sessions = AttendanceSession::all();
foreach ($sessions as $s) {
    $classRef = $s->class_id ? $s->class_id : 'global';
    echo "id={$s->id} name={$s->name} type={$s->type} class_id=$classRef start={$s->start_time} end={$s->end_time} is_active={$s->is_active}\n";
}

echo "\n=== FACE EMBEDDINGS ===\n";
$embeddings = FaceEmbedding::all();
foreach ($embeddings as $e) {
    $isEmbeddingArray = is_array($e->embedding);
    $embeddingSize = $isEmbeddingArray ? count($e->embedding) : strlen($e->embedding);
    $embeddingUnit = $isEmbeddingArray ? 'vectors' : 'bytes';
    echo "id={$e->id} student_id={$e->student_id} quality={$e->quality_score} is_active={$e->is_active} size={$embeddingSize} {$embeddingUnit}\n";
}

echo "\n=== ATTENDANCE RECORDS ===\n";
echo "Count: " . AttendanceRecord::count() . "\n";

echo "\n=== ATTENDANCE QUEUES ===\n";
echo "Count: " . AttendanceQueue::count() . "\n";

echo "\n=== EMAIL LOGS ===\n";
echo "Count: " . EmailLog::count() . "\n";
