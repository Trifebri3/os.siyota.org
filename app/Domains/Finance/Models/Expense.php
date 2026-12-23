<?php

namespace App\Domains\Finance\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    protected $fillable = [
        'expense_request_id',
        'project_id',
        'program_id',
        'actual_amount',
        'transaction_date',
        'payment_reference',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'actual_amount' => 'decimal:2',
            'transaction_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function expenseRequest(): BelongsTo
    {
        return $this->belongsTo(ExpenseRequest::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ExpenseAttachment::class);
    }
}
