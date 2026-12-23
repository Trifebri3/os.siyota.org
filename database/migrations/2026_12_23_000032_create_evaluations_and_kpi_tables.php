<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('self_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('period_label', 32);
            $table->unsignedTinyInteger('scale_max')->default(5);
            $table->json('dimension_scores');
            $table->string('status', 24)->default('submitted');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'program_id', 'period_label']);
        });

        Schema::create('evaluation_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('self_evaluation_id')->constrained('self_evaluations')->cascadeOnDelete();
            $table->string('question_key', 64);
            $table->string('question_text');
            $table->text('answer');
            $table->timestamps();

            $table->index('self_evaluation_id');
        });

        Schema::create('kpi_indicators', function (Blueprint $table) {
            $table->id();
            $table->string('level', 24)->index(); // individual | program | project
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit', 32)->default('%');
            $table->decimal('weight', 5, 2)->default(25.00);
            $table->string('direction', 24)->default('higher_is_better'); // higher_is_better | lower_is_better | threshold
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['level', 'project_id', 'program_id']);
        });

        Schema::create('kpi_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_indicator_id')->constrained('kpi_indicators')->cascadeOnDelete();
            $table->string('period_label', 32);
            $table->decimal('target_value', 15, 4);
            $table->decimal('threshold_min', 15, 4)->nullable();
            $table->decimal('threshold_max', 15, 4)->nullable();
            $table->timestamps();

            $table->unique(['kpi_indicator_id', 'period_label']);
        });

        Schema::create('kpi_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_indicator_id')->constrained('kpi_indicators')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('period_label', 32);
            $table->decimal('actual_value', 15, 4);
            $table->decimal('achievement_percent', 7, 2)->default(0);
            $table->string('evidence_path')->nullable();
            $table->string('verification_status', 24)->default('unverified');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['kpi_indicator_id', 'period_label']);
        });

        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('period_label', 32);
            $table->decimal('task_score', 5, 2);
            $table->decimal('quality_score', 5, 2);
            $table->decimal('attendance_score', 5, 2);
            $table->decimal('collaboration_score', 5, 2);
            $table->decimal('final_kpi_score', 5, 2);
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'program_id', 'period_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_reviews');
        Schema::dropIfExists('kpi_measurements');
        Schema::dropIfExists('kpi_targets');
        Schema::dropIfExists('kpi_indicators');
        Schema::dropIfExists('evaluation_answers');
        Schema::dropIfExists('self_evaluations');
    }
};
