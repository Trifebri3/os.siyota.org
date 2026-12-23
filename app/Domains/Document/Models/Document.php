<?php

namespace App\Domains\Document\Models;

use App\Domains\Document\Enums\ConfidentialityLevel;
use App\Domains\Document\Enums\DocumentApprovalStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'folder_id',
        'document_number',
        'title',
        'description',
        'category',
        'current_version',
        'owner_id',
        'approval_status',
        'confidentiality_level',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'approval_status' => DocumentApprovalStatus::class,
            'confidentiality_level' => ConfidentialityLevel::class,
            'is_public' => 'boolean',
        ];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version_number');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(DocumentVersion::class)->latestOfMany('version_number');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(DocumentAccessLog::class)->latest('accessed_at');
    }
}
