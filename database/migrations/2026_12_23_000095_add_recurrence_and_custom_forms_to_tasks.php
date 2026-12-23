<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'recurrence_type')) {
                $table->string('recurrence_type', 24)->default('none')->after('deadline')->index();
            }
            if (! Schema::hasColumn('tasks', 'recurrence_interval')) {
                $table->unsignedSmallInteger('recurrence_interval')->default(1)->after('recurrence_type');
            }
            if (! Schema::hasColumn('tasks', 'recurrence_end_date')) {
                $table->date('recurrence_end_date')->nullable()->after('recurrence_interval');
            }
            if (! Schema::hasColumn('tasks', 'next_occurrence_at')) {
                $table->dateTime('next_occurrence_at')->nullable()->after('recurrence_end_date')->index();
            }
            if (! Schema::hasColumn('tasks', 'parent_task_id')) {
                $table->foreignId('parent_task_id')->nullable()->after('next_occurrence_at')->constrained('tasks')->nullOnDelete();
            }
            if (! Schema::hasColumn('tasks', 'form_schema')) {
                $table->json('form_schema')->nullable()->after('expected_output');
            }
        });

        if (! Schema::hasTable('task_form_submissions')) {
            Schema::create('task_form_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->json('answers');
                $table->timestamp('submitted_at')->useCurrent();
                $table->timestamps();

                $table->index(['task_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_form_submissions');

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'parent_task_id')) {
                $table->dropConstrainedForeignId('parent_task_id');
            }
            $columns = array_filter(
                ['recurrence_type', 'recurrence_interval', 'recurrence_end_date', 'next_occurrence_at', 'form_schema'],
                fn ($col) => Schema::hasColumn('tasks', $col)
            );
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
