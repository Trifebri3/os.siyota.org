<?php

namespace App\Domains\Finance\Models;

use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectBudget extends Model
{
    protected $fillable = [
        'project_id',
        'fiscal_period',
        'category',
        'line_item',
        'planned_amount',
        'approved_amount',
        'status',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'planned_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function programBudgets(): HasMany
    {
        return $this->hasMany(ProgramBudget::class);
    }
}
