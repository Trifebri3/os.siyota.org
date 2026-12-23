<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('folders')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('confidentiality_level', 32)->default('internal')->index();
            $table->boolean('is_system_folder')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'program_id']);
            $table->index('parent_id');
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->constrained('folders')->cascadeOnDelete();
            $table->string('document_number', 64)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category', 64)->default('general')->index();
            $table->unsignedInteger('current_version')->default(1);
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('approval_status', 32)->default('draft');
            $table->string('confidentiality_level', 32)->default('internal')->index();
            $table->boolean('is_public')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index('folder_id');
        });

        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('file_size');
            $table->char('checksum_sha256', 64);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->text('change_notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['document_id', 'version_number']);
        });

        Schema::create('document_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('permissionable_type', 32);
            $table->unsignedBigInteger('permissionable_id');
            $table->string('grantee_type', 32);
            $table->unsignedBigInteger('grantee_id');
            $table->string('access_level', 32)->default('view');
            $table->timestamps();

            $table->unique(
                ['permissionable_type', 'permissionable_id', 'grantee_type', 'grantee_id'],
                'doc_perms_unique'
            );
        });

        Schema::create('document_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 32);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('accessed_at')->useCurrent();

            $table->index(['document_id', 'accessed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_logs');
        Schema::dropIfExists('document_permissions');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('folders');
    }
};
