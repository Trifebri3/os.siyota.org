<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('project_risks')) {
            Schema::create('project_risks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
                $table->string('category', 32)->default('program_delay')->index();
                $table->string('title');
                $table->text('description');
                $table->string('urgency', 24)->default('medium')->index();
                $table->string('status', 24)->default('open')->index();
                $table->text('mitigation_plan')->nullable();
                $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['project_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_risks');
    }
};
