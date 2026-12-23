<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emission_factors', function (Blueprint $table) {
            $table->id();
            $table->string('category', 48)->index();
            $table->string('scope_type', 32)->index(); // scope_1_direct | scope_2_energy | scope_3_indirect | avoided
            $table->string('name');
            $table->string('unit', 32);
            $table->decimal('factor_kg_co2e', 16, 6);
            $table->string('source');
            $table->unsignedSmallInteger('reference_year');
            $table->string('methodology')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('carbon_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('emission_factor_id')->constrained('emission_factors')->restrictOnDelete();
            $table->date('activity_date')->index();
            $table->decimal('quantity', 16, 6);
            $table->string('unit', 32);
            $table->text('notes')->nullable();
            $table->string('evidence_path')->nullable();
            $table->foreignId('responsible_officer_id')->constrained('users')->restrictOnDelete();
            $table->string('verification_status', 24)->default('submitted')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'activity_date']);
        });

        Schema::create('carbon_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carbon_activity_id')->unique()->constrained('carbon_activities')->cascadeOnDelete();
            $table->decimal('factor_snapshot_kg', 16, 6);
            $table->decimal('co2e_kg', 16, 6);
            $table->decimal('co2e_tonnes', 16, 6);
            $table->string('scope_type', 32)->index();
            $table->timestamp('calculated_at')->useCurrent();
        });

        Schema::create('carbon_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carbon_activity_id')->constrained('carbon_activities')->cascadeOnDelete();
            $table->foreignId('verifier_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 24); // verified | rejected
            $table->text('notes')->nullable();
            $table->timestamp('verified_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carbon_verifications');
        Schema::dropIfExists('carbon_calculations');
        Schema::dropIfExists('carbon_activities');
        Schema::dropIfExists('emission_factors');
    }
};
