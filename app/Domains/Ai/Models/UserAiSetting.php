<?php

namespace App\Domains\Ai\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAiSetting extends Model
{
    protected $fillable = [
        'user_id',
        'provider',
        'encrypted_api_key',
        'model',
        'persona_name',
        'communication_style',
        'custom_system_prompt',
        'language',
        'formality',
        'response_length',
        'auto_execute_low_risk',
        'requests_count',
        'last_used_at',
    ];

    protected $hidden = [
        'encrypted_api_key',
    ];

    protected function casts(): array
    {
        return [
            'encrypted_api_key' => 'encrypted',
            'auto_execute_low_risk' => 'boolean',
            'requests_count' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
