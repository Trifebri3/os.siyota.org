<?php

namespace App\Domains\Ai\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLinkedinAccount extends Model
{
    protected $fillable = [
        'user_id',
        'linkedin_member_urn',
        'profile_name',
        'profile_email',
        'avatar_url',
        'encrypted_access_token',
        'encrypted_refresh_token',
        'token_expires_at',
        'status',
        'auto_draft_on_task',
        'auto_draft_on_milestone',
        'auto_draft_on_event',
        'auto_publish_enabled',
    ];

    protected $hidden = [
        'encrypted_access_token',
        'encrypted_refresh_token',
    ];

    protected function casts(): array
    {
        return [
            'encrypted_access_token' => 'encrypted',
            'encrypted_refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'auto_draft_on_task' => 'boolean',
            'auto_draft_on_milestone' => 'boolean',
            'auto_draft_on_event' => 'boolean',
            'auto_publish_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
