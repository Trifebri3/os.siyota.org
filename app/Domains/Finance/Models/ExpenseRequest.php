<?php

namespace App\Domains\Finance\Models;

use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'request_number',
        'project_id',
        'program_id',
        'program_budget_id',
        'requested_by',
        'title',
        'justification',
        'total_amount',
        'requires_board_approval',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'requires_board_approval' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExpenseRequestItem::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ExpenseApproval::class)->latest('decided_at');
    }

    public function expense(): HasOne
    {
        return $this->hasOne(Expense::class);
    }
}
