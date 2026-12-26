<?php

namespace App\Models;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Auth\Models\Invitation;
use App\Domains\Governance\Models\ActivityLog;
use App\Domains\Organization\Models\AgreementAcceptance;
use App\Domains\Organization\Models\MembershipAgreement;
use App\Domains\Organization\Models\OrganizationMember;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'core_user_id',
        'yota_id',
        'keycloak_sub',
        'name',
        'email',
        'password',
        'google_id',
        'avatar_path',
        'phone',
        'domicile',
        'education',
        'bio',
        'organization_experience',
        'interests',
        'qr_token',
        'membership_status',
        'membership_type',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'membership_status' => MembershipStatus::class,
        ];
    }

    public function organizationMember(): HasOne
    {
        return $this->hasOne(OrganizationMember::class);
    }

    public function agreementAcceptances(): HasMany
    {
        return $this->hasMany(AgreementAcceptance::class);
    }

    public function sentInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'invited_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'actor_id');
    }

    public function hasAcceptedAgreement(MembershipAgreement $agreement): bool
    {
        return $this->agreementAcceptances()
            ->where('membership_agreement_id', $agreement->id)
            ->exists();
    }

    public function primaryRoleName(): ?string
    {
        return $this->getRoleNames()->first();
    }

    /**
     * Angka anggaran / RAB hanya boleh dilihat oleh Board, Project Advisor, dan Project Officer.
     */
    public function canViewBudgetFigures(): bool
    {
        return $this->hasAnyRole([
            RoleName::Board->value,
            RoleName::ProjectAdvisor->value,
            RoleName::ProjectOfficer->value,
        ]);
    }
}
