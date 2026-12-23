<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('background')->nullable();
            $table->text('objectives')->nullable();
            $table->text('expected_outputs')->nullable();
            $table->text('expected_outcomes')->nullable();
            $table->text('expected_impact')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 32)->default('planning')->index();
            $table->foreignId('project_officer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('board_supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('total_budget', 15, 2)->default(0);
            $table->unsignedInteger('target_beneficiaries')->default(0);
            $table->decimal('carbon_baseline_kg', 16, 6)->nullable();
            $table->string('publication_status', 32)->default('internal')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_officer_id', 'status']);
        });

        Schema::create('project_phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamps();

            $table->index(['project_id', 'sort_order']);
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_in_project', 64)->default('member');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });

        Schema::create('project_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name');
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->index('project_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_locations');
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('project_phases');
        Schema::dropIfExists('projects');
    }
};
