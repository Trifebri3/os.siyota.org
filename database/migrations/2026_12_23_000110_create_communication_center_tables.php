<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('communication_integrations')) {
            Schema::create('communication_integrations', function (Blueprint $table) {
                $table->id();
                $table->string('channel', 24)->unique(); // whatsapp | email
                $table->string('provider', 64)->default('official_api');
                $table->string('sender_name', 120)->nullable();
                $table->string('sender_identifier', 160)->nullable(); // WA phone/ID or Email address
                $table->text('encrypted_credentials')->nullable(); // encrypted JSON (never exposed to frontend)
                $table->string('status', 24)->default('disconnected'); // disconnected | connected | error
                $table->timestamp('last_verified_at')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('communication_templates')) {
            Schema::create('communication_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('category', 32)->default('announcement')->index();
                $table->string('channel', 24)->default('both'); // whatsapp | email | both
                $table->string('subject')->nullable();
                $table->text('body');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('notification_rules')) {
            Schema::create('notification_rules', function (Blueprint $table) {
                $table->id();
                $table->string('event_key', 64)->unique();
                $table->string('event_label');
                $table->boolean('in_app_enabled')->default(true);
                $table->boolean('whatsapp_enabled')->default(false);
                $table->boolean('email_enabled')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('broadcast_campaigns')) {
            Schema::create('broadcast_campaigns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
                $table->foreignId('template_id')->nullable()->constrained('communication_templates')->nullOnDelete();
                $table->string('segment', 40)->default('all_project_members'); // all_project_members | project_leaders | volunteers | program_members
                $table->string('channel', 24)->default('both'); // whatsapp | email | both
                $table->string('subject')->nullable();
                $table->text('message');
                $table->dateTime('scheduled_at')->nullable()->index();
                $table->string('status', 24)->default('sent')->index(); // scheduled | processing | sent | cancelled | failed
                $table->unsignedInteger('recipients_count')->default(0);
                $table->timestamp('sent_at')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('communication_logs')) {
            Schema::create('communication_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('broadcast_campaign_id')->nullable()->constrained('broadcast_campaigns')->cascadeOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('recipient_contact', 160)->nullable();
                $table->string('channel', 24)->index(); // whatsapp | email | in_app
                $table->string('category', 32)->default('broadcast');
                $table->string('subject')->nullable();
                $table->text('body_preview');
                $table->string('status', 24)->default('queued')->index(); // queued | processing | sent | delivered | read | failed | cancelled
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['channel', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('communication_logs');
        Schema::dropIfExists('broadcast_campaigns');
        Schema::dropIfExists('notification_rules');
        Schema::dropIfExists('communication_templates');
        Schema::dropIfExists('communication_integrations');
    }
};
