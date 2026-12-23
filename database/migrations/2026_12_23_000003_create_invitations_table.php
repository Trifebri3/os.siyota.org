<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('email');
            $table->char('token', 64)->unique();
            $table->string('role_name', 64);
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->unsignedBigInteger('program_id')->nullable()->index();
            $table->foreignId('invited_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('pending');
            $table->timestamp('expires_at')->index();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['email', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
