<?php

namespace App\Domains\Project\Enums;

enum PublicationStatus: string
{
    case Internal = 'internal';
    case PendingApproval = 'pending_approval';
    case Published = 'published';
}
