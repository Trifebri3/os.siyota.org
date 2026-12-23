<?php

namespace App\Domains\Communication\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationIntegration extends Model
{
    protected $fillable = [
        'channel',
        'provider',
        'sender_name',
        'sender_identifier',
        'encrypted_credentials',
        'status',
        'last_verified_at',
        'updated_by',
    ];

    protected $hidden = [
        'encrypted_credentials',
    ];

    protected function casts(): array
    {
        return [
            'encrypted_credentials' => 'encrypted',
            'last_verified_at' => 'datetime',
        ];
    }
}
