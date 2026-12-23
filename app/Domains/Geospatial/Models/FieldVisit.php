<?php

namespace App\Domains\Geospatial\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FieldVisit extends Model
{
    protected $fillable = [
        'implementation_site_id',
        'visitor_id',
        'visit_date',
        'summary',
        'findings',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(ImplementationSite::class, 'implementation_site_id');
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'visitor_id');
    }
}
