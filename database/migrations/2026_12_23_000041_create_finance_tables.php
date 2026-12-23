<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('fiscal_period', 32)->default('2026');
            $table->string('category', 64);
            $table->string('line_item');
            $table->decimal('planned_amount', 15, 2)->default(0);
            $table->decimal('approved_amount', 15, 2)->default(0);
            $table->string('status', 24)->default('approved');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'fiscal_period']);
        });

        Schema::create('program_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('project_budget_id')->nullable()->constrained('project_budgets')->nullOnDelete();
            $table->string('category', 64);
            $table->string('line_item');
            $table->decimal('planned_amount', 15, 2)->default(0);
            $table->decimal('approved_amount', 15, 2)->default(0);
            $table->string('status', 24)->default('approved');
            $table->timestamps();

            $table->index('program_id');
        });

        Schema::create('expense_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 40)->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('program_budget_id')->nullable()->constrained('program_budgets')->nullOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('justification')->nullable();
            $table->decimal('total_amount', 15, 2);
            $table->boolean('requires_board_approval')->default(false);
            $table->string('status', 32)->default('submitted')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'status']);
            $table->index(['program_id', 'status']);
        });

        Schema::create('expense_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_request_id')->constrained('expense_requests')->cascadeOnDelete();
            $table->string('description');
            $table->decimal('quantity', 12, 3)->default(1);
            $table->string('unit', 32)->default('unit');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('expense_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_request_id')->constrained('expense_requests')->cascadeOnDelete();
            $table->string('tier', 16); // po | board
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('delegated_from')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 32); // approved | rejected | revision_required | escalated
            $table->text('notes')->nullable();
            $table->timestamp('decided_at')->useCurrent();

            $table->index(['expense_request_id', 'tier']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_request_id')->unique()->constrained('expense_requests')->restrictOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->decimal('actual_amount', 15, 2);
            $table->date('transaction_date');
            $table->string('payment_reference', 100)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'transaction_date']);
        });

        Schema::create('expense_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->string('type', 32)->default('receipt');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_attachments');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_approvals');
        Schema::dropIfExists('expense_request_items');
        Schema::dropIfExists('expense_requests');
        Schema::dropIfExists('program_budgets');
        Schema::dropIfExists('project_budgets');
    }
};
