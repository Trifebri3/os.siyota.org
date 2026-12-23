<?php

namespace App\Domains\Document\Models;

use App\Domains\Document\Enums\ConfidentialityLevel;
use App\Domains\Organization\Models\Organization;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Folder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'project_id',
        'program_id',
        'parent_id',
        'name',
        'slug',
        'confidentiality_level',
        'is_system_folder',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'confidentiality_level' => ConfidentialityLevel::class,
            'is_system_folder' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Build ordered breadcrumb trail from root to this folder.
     *
     * @return list<array{id: int, name: string}>
     */
    public function breadcrumbs(): array
    {
        $trail = [];
        $current = $this;
        $depth = 0;

        while ($current !== null && $depth < 15) {
            array_unshift($trail, [
                'id' => $current->id,
                'name' => $current->name,
            ]);
            $current = $current->parent;
            $depth++;
        }

        return $trail;
    }
}
