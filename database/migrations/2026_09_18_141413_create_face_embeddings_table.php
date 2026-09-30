<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // pgvector extension is PostgreSQL-specific
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        }

        Schema::create('face_embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();
            // Use json for SQLite compatibility in testing; pgvector vector column for production
            if (DB::getDriverName() === 'pgsql') {
                $table->vector('embedding', 512); // 512-dim float32 vector, InsightFace ArcFace (buffalo_l)
            } else {
                $table->json('embedding'); // Fallback for SQLite / MySQL
            }
            $table->decimal('quality_score', 4, 3)->default(0.000);
            $table->integer('enrollment_count')->default(1);
            $table->jsonb('metadata')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();

            $table->index('student_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_embeddings');
    }
};
