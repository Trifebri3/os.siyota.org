<?php

namespace App\Domains\Finance\Models;

use App\Domains\Program\Models\Program;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramBudget extends Model
{
    protected $fillable = [
        'program_id',
        'project_budget_id',
        'category',
        'line_item',
        'planned_amount',
        'approved_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'planned_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function projectBudget(): BelongsTo
    {
        return $this->belongsTo(ProjectBudget::class);
    }
}
