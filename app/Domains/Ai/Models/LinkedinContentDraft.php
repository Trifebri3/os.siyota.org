<?php

namespace App\Domains\Ai\Models;

use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkedinContentDraft extends Model
{
    protected $fillable = [
        'user_id',
        'project_id',
        'source_type',
        'title',
        'caption',
        'scheduled_at',
        'status',
        'linkedin_post_urn',
        'error_message',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
