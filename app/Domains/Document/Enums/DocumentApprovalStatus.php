<?php

namespace App\Domains\Document\Enums;

enum DocumentApprovalStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Archived = 'archived';
}
