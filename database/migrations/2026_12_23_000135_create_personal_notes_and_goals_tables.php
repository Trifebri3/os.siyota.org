<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personal_notes')) {
            Schema::create('personal_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('content');
                $table->string('color', 24)->default('mint'); // mint | sand | sky | rose | white
                $table->boolean('is_pinned')->default(false);
                $table->timestamps();

                $table->index(['user_id', 'is_pinned']);
            });
        }

        if (! Schema::hasTable('personal_goals')) {
            Schema::create('personal_goals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->string('category', 40)->default('pengembangan');
                $table->unsignedInteger('target_value')->default(5);
                $table->unsignedInteger('current_value')->default(0);
                $table->string('unit', 32)->default('langkah');
                $table->date('target_date')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_goals');
        Schema::dropIfExists('personal_notes');
    }
};
