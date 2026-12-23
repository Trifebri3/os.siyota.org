<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impact_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('type', 24)->default('outcome'); // output | outcome | impact
            $table->string('name');
            $table->string('unit', 32);
            $table->decimal('target_value', 15, 4)->default(0);
            $table->text('methodology')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        Schema::create('impact_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('impact_indicator_id')->constrained('impact_indicators')->cascadeOnDelete();
            $table->date('measured_at');
            $table->decimal('actual_value', 15, 4);
            $table->string('evidence_path')->nullable();
            $table->string('verification_status', 24)->default('unverified');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('impact_stakeholders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('group_name');
            $table->text('role_description')->nullable();
            $table->unsignedInteger('estimated_count')->default(0);
            $table->timestamps();
        });

        Schema::create('impact_valuations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('impact_stakeholder_id')->nullable()->constrained('impact_stakeholders')->nullOnDelete();
            $table->string('valuation_type', 16)->default('sroi'); // roi | sroi
            $table->string('outcome_name');
            $table->string('financial_proxy');
            $table->decimal('proxy_value', 15, 2);
            $table->decimal('total_investment', 15, 2);
            $table->decimal('discount_rate', 5, 2)->default(3.50);
            $table->unsignedTinyInteger('duration_years')->default(1);
            $table->text('evidence_notes')->nullable();
            $table->string('verification_status', 24)->default('draft')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('impact_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('impact_valuation_id')->unique()->constrained('impact_valuations')->cascadeOnDelete();
            $table->decimal('deadweight_pct', 5, 2)->default(0);
            $table->decimal('attribution_pct', 5, 2)->default(0);
            $table->decimal('displacement_pct', 5, 2)->default(0);
            $table->decimal('dropoff_pct', 5, 2)->default(0);
            $table->decimal('present_value', 15, 2)->default(0);
            $table->decimal('calculated_ratio', 10, 4)->default(0);
            $table->timestamps();
        });

        Schema::create('implementation_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('site_leader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('beneficiary_target')->default(0);
            $table->unsignedInteger('actual_beneficiaries')->default(0);
            $table->string('status', 24)->default('active')->index();
            $table->boolean('is_public')->default(false)->index();
            $table->boolean('consent_verified')->default(false);
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('field_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('implementation_site_id')->constrained('implementation_sites')->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained('users')->restrictOnDelete();
            $table->date('visit_date');
            $table->text('summary');
            $table->text('findings')->nullable();
            $table->timestamps();
        });

        Schema::create('geotagged_documentation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('implementation_site_id')->constrained('implementation_sites')->cascadeOnDelete();
            $table->foreignId('field_visit_id')->nullable()->constrained('field_visits')->nullOnDelete();
            $table->string('file_path');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('caption')->nullable();
            $table->boolean('is_public')->default(false);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geotagged_documentation');
        Schema::dropIfExists('field_visits');
        Schema::dropIfExists('implementation_sites');
        Schema::dropIfExists('impact_adjustments');
        Schema::dropIfExists('impact_valuations');
        Schema::dropIfExists('impact_stakeholders');
        Schema::dropIfExists('impact_measurements');
        Schema::dropIfExists('impact_indicators');
    }
};
