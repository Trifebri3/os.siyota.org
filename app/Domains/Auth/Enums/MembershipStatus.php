<?php

namespace App\Domains\Auth\Enums;

enum MembershipStatus: string
{
    case Invited = 'invited';
    case PendingApproval = 'pending_approval';
    case Onboarding = 'onboarding';
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
}
