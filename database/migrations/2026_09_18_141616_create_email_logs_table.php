<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('parents')->nullOnDelete();
            $table->string('recipient_email');
            $table->string('subject');
            $table->text('body')->nullable();
            $table->enum('type', ['recorded', 'late', 'failed', 'daily_summary', 'weekly_summary', 'system']);
            $table->enum('status', ['pending', 'sending', 'sent', 'failed', 'bounced'])->default('pending');
            $table->string('message_id')->nullable(); // SMTP message ID
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('student_id');
            $table->index('parent_id');
            $table->index('type');
            $table->index('status');
            $table->index('sent_at');
            $table->index('recipient_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
