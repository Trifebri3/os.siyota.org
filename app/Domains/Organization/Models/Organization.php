<?php

namespace App\Domains\Organization\Models;

use App\Domains\Auth\Models\Invitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'legal_name',
        'tagline',
        'description',
        'vision',
        'mission',
        'logo_path',
        'email',
        'phone',
        'website',
        'address',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function membershipAgreements(): HasMany
    {
        return $this->hasMany(MembershipAgreement::class);
    }

    public function activeAgreement(): HasOne
    {
        return $this->hasOne(MembershipAgreement::class)->where('is_active', true)->latestOfMany('published_at');
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings ?? [], $key, $default);
    }
}
