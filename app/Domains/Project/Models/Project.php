<?php

namespace App\Domains\Project\Models;

use App\Domains\Document\Models\Folder;
use App\Domains\Organization\Models\Organization;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Enums\ProjectStatus;
use App\Domains\Project\Enums\PublicationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'code',
        'redeem_code',
        'name',
        'description',
        'background',
        'objectives',
        'expected_outputs',
        'expected_outcomes',
        'expected_impact',
        'start_date',
        'end_date',
        'status',
        'project_officer_id',
        'board_supervisor_id',
        'total_budget',
        'target_beneficiaries',
        'carbon_baseline_kg',
        'publication_status',
        'is_open_for_members',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => ProjectStatus::class,
            'publication_status' => PublicationStatus::class,
            'is_open_for_members' => 'boolean',
            'total_budget' => 'decimal:2',
            'carbon_baseline_kg' => 'decimal:6',
            'published_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function projectOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_officer_id');
    }

    public function boardSupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'board_supervisor_id');
    }

    public function phases(): HasMany
    {
        return $this->hasMany(ProjectPhase::class)->orderBy('sort_order');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ProjectLocation::class);
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    public function hasMember(User $user): bool
    {
        if ($this->project_officer_id === $user->id || $this->board_supervisor_id === $user->id) {
            return true;
        }

        if ($this->members()->where('user_id', $user->id)->exists()) {
            return true;
        }

        return $this->programs()
            ->where(function ($q) use ($user) {
                $q->where('program_leader_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id));
            })
            ->exists();
    }
}
