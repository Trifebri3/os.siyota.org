<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personal_todos')) {
            Schema::create('personal_todos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('notes')->nullable();
                $table->string('category', 32)->default('pribadi')->index();
                $table->string('priority', 16)->default('medium')->index();
                $table->dateTime('due_date')->nullable()->index();
                $table->boolean('is_completed')->default(false)->index();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'is_completed']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_todos');
    }
};
