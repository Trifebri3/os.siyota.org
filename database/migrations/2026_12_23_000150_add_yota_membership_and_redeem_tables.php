<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'membership_type')) {
                // yota_member (Anggota YOTA) | non_member (Non-Anggota / Wajib Invite)
                $table->string('membership_type', 24)->default('non_member')->after('membership_status')->index();
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'redeem_code')) {
                $table->string('redeem_code', 40)->nullable()->unique()->after('code');
            }
            if (! Schema::hasColumn('projects', 'is_open_for_members')) {
                $table->boolean('is_open_for_members')->default(true)->after('publication_status');
            }
        });

        if (! Schema::hasTable('project_join_requests')) {
            Schema::create('project_join_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('redeem_code_used', 40)->nullable();
                $table->text('note')->nullable();
                $table->string('status', 24)->default('pending')->index(); // pending | approved | rejected
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['project_id', 'user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_join_requests');

        Schema::table('projects', function (Blueprint $table) {
            $cols = array_filter(['redeem_code', 'is_open_for_members'], fn ($c) => Schema::hasColumn('projects', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'membership_type')) {
                $table->dropColumn('membership_type');
            }
        });
    }
};
