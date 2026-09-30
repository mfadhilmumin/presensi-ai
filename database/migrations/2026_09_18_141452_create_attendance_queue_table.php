<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_queue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $table->foreignId('school_location_id')->nullable()->constrained('school_locations')->nullOnDelete();
            $table->date('attendance_date');
            $table->jsonb('payload'); // image_base64, latitude, longitude, device_info, etc.
            $table->enum('status', ['pending', 'processing', 'processed', 'failed'])->default('pending');
            $table->integer('attempts')->default(0);
            $table->integer('max_attempts')->default(3);
            $table->text('error_message')->nullable();
            $table->jsonb('result')->nullable(); // face_similarity, liveness_score, matched_student_id
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index('student_id');
            $table->index('session_id');
            $table->index('status');
            $table->index('attendance_date');
            $table->index(['status', 'attempts']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_queue');
    }
};
