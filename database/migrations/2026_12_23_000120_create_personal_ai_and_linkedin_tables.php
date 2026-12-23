<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_ai_settings')) {
            Schema::create('user_ai_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('provider', 32)->default('gemini');
                $table->text('encrypted_api_key')->nullable(); // encrypted per-user Gemini API key
                $table->string('model', 64)->default('gemini-2.5-flash');
                $table->string('persona_name', 100)->default('IMPACT AI Assistant');
                $table->string('communication_style', 255)->default('Profesional, ramah, ringkas, solutif, memahami konteks manajemen proyek sosial.');
                $table->text('custom_system_prompt')->nullable();
                $table->string('language', 12)->default('id');
                $table->string('formality', 24)->default('professional'); // casual | professional | formal
                $table->string('response_length', 24)->default('concise'); // concise | balanced | detailed
                $table->boolean('auto_execute_low_risk')->default(false);
                $table->unsignedInteger('requests_count')->default(0);
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_linkedin_accounts')) {
            Schema::create('user_linkedin_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('linkedin_member_urn', 120)->nullable();
                $table->string('profile_name', 160)->nullable();
                $table->string('profile_email', 160)->nullable();
                $table->string('avatar_url', 500)->nullable();
                $table->text('encrypted_access_token')->nullable();
                $table->text('encrypted_refresh_token')->nullable();
                $table->timestamp('token_expires_at')->nullable();
                $table->string('status', 24)->default('disconnected'); // disconnected | connected | expired
                $table->boolean('auto_draft_on_task')->default(true);
                $table->boolean('auto_draft_on_milestone')->default(true);
                $table->boolean('auto_draft_on_event')->default(false);
                $table->boolean('auto_publish_enabled')->default(false); // default OFF: user must approve
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('linkedin_content_drafts')) {
            Schema::create('linkedin_content_drafts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->string('source_type', 40)->default('ai_workspace'); // ai_workspace | task_completed | milestone | event
                $table->string('title');
                $table->text('caption');
                $table->dateTime('scheduled_at')->nullable()->index();
                $table->string('status', 24)->default('draft')->index(); // draft | approved | scheduled | published | failed | rejected
                $table->string('linkedin_post_urn', 160)->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasTable('ai_action_proposals')) {
            Schema::create('ai_action_proposals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->string('input_mode', 24)->default('text'); // text | voice
                $table->text('user_input');
                $table->text('ai_summary')->nullable();
                $table->string('proposal_type', 32)->index(); // logbook | task | linkedin_draft | followup
                $table->json('payload');
                $table->string('status', 24)->default('pending')->index(); // pending | approved | rejected | executed | failed
                $table->string('execution_note', 255)->nullable();
                $table->timestamp('executed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_action_proposals');
        Schema::dropIfExists('linkedin_content_drafts');
        Schema::dropIfExists('user_linkedin_accounts');
        Schema::dropIfExists('user_ai_settings');
    }
};
