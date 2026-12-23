<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('program_announcements')) {
            Schema::create('program_announcements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
                $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
                $table->string('category', 32)->default('announcement')->index();
                $table->string('title');
                $table->text('message');
                $table->boolean('is_pinned')->default(false);
                $table->timestamps();

                $table->index(['program_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('program_announcements');
    }
};
