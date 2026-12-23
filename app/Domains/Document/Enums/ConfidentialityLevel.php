<?php

namespace App\Domains\Document\Enums;

enum ConfidentialityLevel: string
{
    case Public = 'public';
    case Internal = 'internal';
    case Restricted = 'restricted';
    case Confidential = 'confidential';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Public',
            self::Internal => 'Internal',
            self::Restricted => 'Restricted',
            self::Confidential => 'Confidential',
        };
    }

    public function isPrivate(): bool
    {
        return in_array($this, [self::Restricted, self::Confidential], true);
    }
}
