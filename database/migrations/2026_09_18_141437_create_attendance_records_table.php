<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $table->foreignId('school_location_id')->nullable()->constrained('school_locations')->nullOnDelete();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'late', 'absent', 'sick', 'permission', 'provisional'])->default('absent');
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->integer('distance_meters')->nullable();
            $table->decimal('face_similarity', 5, 4)->nullable(); // 0.0000 - 1.0000
            $table->decimal('liveness_score', 5, 4)->nullable(); // 0.0000 - 1.0000
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'session_id', 'attendance_date'], 'unique_student_session_date');
            $table->index('student_id');
            $table->index('session_id');
            $table->index('attendance_date');
            $table->index('status');
            $table->index(['attendance_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
