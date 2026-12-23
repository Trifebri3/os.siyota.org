<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'domicile')) {
                $table->string('domicile', 150)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('users', 'education')) {
                $table->string('education', 180)->nullable()->after('domicile');
            }
            if (! Schema::hasColumn('users', 'organization_experience')) {
                $table->text('organization_experience')->nullable()->after('bio');
            }
            if (! Schema::hasColumn('users', 'interests')) {
                $table->string('interests', 255)->nullable()->after('organization_experience');
            }
        });

        if (! Schema::hasTable('impact_stories')) {
            Schema::create('impact_stories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
                $table->string('title');
                $table->text('story');
                $table->string('photo_path')->nullable();
                $table->string('status', 24)->default('submitted')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('impact_stories');

        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['domicile', 'education', 'organization_experience', 'interests'],
                fn ($col) => Schema::hasColumn('users', $col)
            );
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
