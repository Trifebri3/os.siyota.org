<?php

namespace App\Domains\Project\Enums;

enum ProjectStatus: string
{
    case Planning = 'planning';
    case Preparation = 'preparation';
    case Active = 'active';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'Perencanaan',
            self::Preparation => 'Persiapan',
            self::Active => 'Aktif',
            self::OnHold => 'Ditunda',
            self::Completed => 'Selesai',
            self::Archived => 'Diarsipkan',
        };
    }
}
