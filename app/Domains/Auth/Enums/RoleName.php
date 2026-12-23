<?php

namespace App\Domains\Auth\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Board = 'board';
    case ProjectAdvisor = 'project_advisor';
    case ProjectOfficer = 'project_officer';
    case ProgramLeader = 'program_leader';
    case Volunteer = 'volunteer';
    case Partner = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Administrator',
            self::Board => 'Dewan Pengawas / Board',
            self::ProjectAdvisor => 'Project Advisor (PA)',
            self::ProjectOfficer => 'Project Officer (PO)',
            self::ProgramLeader => 'Project Leader (PL)',
            self::Volunteer => 'Relawan / Anggota',
            self::Partner => 'Mitra (Partner)',
        };
    }

    /**
     * Roles that a Project Officer is allowed to invite.
     *
     * @return list<string>
     */
    public static function projectOfficerInvitable(): array
    {
        return [
            self::ProgramLeader->value,
            self::Volunteer->value,
            self::Partner->value,
        ];
    }

    /**
     * All invitable roles for Super Administrator.
     *
     * @return list<string>
     */
    public static function allValues(): array
    {
        return array_map(fn (self $r) => $r->value, self::cases());
    }
}
