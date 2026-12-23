<?php

namespace App\Domains\Program\Models;

use App\Domains\Document\Models\Folder;
use App\Domains\Program\Enums\ProgramStatus;
use App\Domains\Project\Enums\PublicationStatus;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'code',
        'name',
        'description',
        'objectives',
        'targets_summary',
        'program_leader_id',
        'start_date',
        'end_date',
        'budget_allocation',
        'progress_percent',
        'status',
        'public_cover_photo_path',
        'public_gallery',
        'publication_status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget_allocation' => 'decimal:2',
            'progress_percent' => 'decimal:2',
            'status' => ProgramStatus::class,
            'public_gallery' => 'array',
            'publication_status' => PublicationStatus::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'program_leader_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProgramMember::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ProgramLocation::class);
    }

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    public function isLedBy(User $user): bool
    {
        return $this->program_leader_id === $user->id;
    }

    public function hasMember(User $user): bool
    {
        return $this->isLedBy($user) || $this->members()->where('user_id', $user->id)->exists();
    }
}
