<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->date('log_date')->index();
            $table->string('activity');
            $table->text('work_description');
            $table->text('result')->nullable();
            $table->text('challenges')->nullable();
            $table->text('next_action')->nullable();
            $table->unsignedInteger('time_spent_minutes')->default(60);
            $table->string('status', 32)->default('submitted')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'log_date']);
            $table->index(['program_id', 'status']);
        });

        Schema::create('progress_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_type', 32)->index(); // weekly_program | monthly_project
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('title');
            $table->json('structured_data');
            $table->string('status', 32)->default('draft')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'report_type', 'status']);
        });

        Schema::create('report_attachments', function (Blueprint $table) {
            $table->id();
            $table->string('reportable_type');
            $table->unsignedBigInteger('reportable_id');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('file_size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['reportable_type', 'reportable_id']);
        });

        Schema::create('report_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('reviewable_type');
            $table->unsignedBigInteger('reviewable_id');
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 32); // approved | revision_required | rejected
            $table->text('feedback')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();

            $table->index(['reviewable_type', 'reviewable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_reviews');
        Schema::dropIfExists('report_attachments');
        Schema::dropIfExists('progress_reports');
        Schema::dropIfExists('logbooks');
    }
};
