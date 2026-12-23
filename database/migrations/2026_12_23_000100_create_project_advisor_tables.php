<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('advisor_instructions')) {
            Schema::create('advisor_instructions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('advisor_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('project_officer_id')->constrained('users')->restrictOnDelete();
                $table->string('type', 32)->default('instruction')->index(); // instruction | additional_task | evaluation_action | closing_recommendation
                $table->string('recommendation_code', 24)->nullable(); // continue | improve | restructure | escalate | close
                $table->string('title');
                $table->text('description');
                $table->text('expected_output')->nullable();
                $table->string('priority', 24)->default('medium')->index();
                $table->dateTime('deadline')->nullable()->index();
                $table->string('status', 24)->default('open')->index(); // open | in_progress | under_review | revision_required | completed
                $table->text('po_response')->nullable();
                $table->boolean('capacity_warning')->default(false);
                $table->text('advisor_feedback')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['project_id', 'status']);
            });
        }

        if (! Schema::hasTable('po_evaluations')) {
            Schema::create('po_evaluations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('advisor_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('project_officer_id')->constrained('users')->restrictOnDelete();
                $table->string('period_label', 80);
                $table->json('scores');
                $table->decimal('weighted_score', 5, 2);
                $table->text('strengths')->nullable();
                $table->text('recommendations')->nullable();
                $table->text('po_response')->nullable();
                $table->timestamp('po_responded_at')->nullable();
                $table->timestamps();

                $table->index(['project_id', 'project_officer_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('po_evaluations');
        Schema::dropIfExists('advisor_instructions');
    }
};
