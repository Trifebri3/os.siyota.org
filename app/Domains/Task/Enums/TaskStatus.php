<?php

namespace App\Domains\Task\Enums;

enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Completed = 'completed';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'Belum Dikerjakan',
            self::InProgress => 'Sedang Berjalan',
            self::Review => 'Menunggu Tinjauan',
            self::Completed => 'Selesai',
            self::Blocked => 'Terkendala',
        };
    }
}
