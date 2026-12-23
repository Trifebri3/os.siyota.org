<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('board_decisions')) {
            Schema::create('board_decisions', function (Blueprint $table) {
                $table->id();
                $table->string('decision_number', 40)->unique();
                $table->date('decision_date');
                $table->string('topic');
                $table->text('resolution');
                $table->unsignedSmallInteger('votes_for')->default(1);
                $table->unsignedSmallInteger('votes_against')->default(0);
                $table->unsignedSmallInteger('votes_abstain')->default(0);
                $table->text('dissenting_opinion')->nullable();
                $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('deadline')->nullable();
                $table->string('status', 24)->default('approved')->index(); // pending_vote | approved | rejected | in_progress | implemented
                $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('board_mandates')) {
            Schema::create('board_mandates', function (Blueprint $table) {
                $table->id();
                $table->string('mandate_number', 40)->unique();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('recipient_user_id')->constrained('users')->restrictOnDelete();
                $table->string('title');
                $table->text('basis'); // Dasar pemberian mandat
                $table->text('scope'); // Ruang lingkup
                $table->text('target_output');
                $table->date('deadline')->nullable();
                $table->string('status', 24)->default('active')->index(); // active | in_progress | completed | revoked
                $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('advisor_evaluations')) {
            Schema::create('advisor_evaluations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('advisor_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('evaluated_by')->constrained('users')->restrictOnDelete();
                $table->string('period_label', 80);
                $table->json('scores');
                $table->decimal('weighted_score', 5, 2);
                $table->text('strengths')->nullable();
                $table->text('recommendations')->nullable();
                $table->text('advisor_response')->nullable();
                $table->timestamp('advisor_responded_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor_evaluations');
        Schema::dropIfExists('board_mandates');
        Schema::dropIfExists('board_decisions');
    }
};
