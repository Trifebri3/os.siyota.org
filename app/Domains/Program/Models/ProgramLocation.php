<?php

namespace App\Domains\Program\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramLocation extends Model
{
    protected $fillable = [
        'program_id',
        'name',
        'address',
        'latitude',
        'longitude',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
