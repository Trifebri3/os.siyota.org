<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->char('session_token', 64)->unique();
            $table->boolean('allow_self_checkin')->default(false);
            $table->boolean('require_selfie')->default(true);
            $table->boolean('require_gps')->default(true);
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->dateTime('late_after')->nullable();
            $table->string('status', 24)->default('open')->index();
            $table->timestamps();

            $table->index(['event_id', 'status']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('scanner_officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_in_at');
            $table->dateTime('checked_out_at')->nullable();
            $table->boolean('qr_verified')->default(false);
            $table->string('status', 32)->default('pending_verification')->index();
            $table->string('verification_status', 24)->default('unverified')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['attendance_session_id', 'user_id']);
            $table->index(['user_id', 'checked_in_at']);
        });

        Schema::create('attendance_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->unique()->constrained('attendances')->cascadeOnDelete();
            $table->string('selfie_path')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('gps_accuracy_m', 8, 2)->nullable();
            $table->timestamp('captured_at')->useCurrent();
            $table->timestamp('retention_until')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_evidence');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('attendance_sessions');
    }
};
