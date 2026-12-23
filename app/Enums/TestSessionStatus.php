<?php

namespace App\Enums;

enum TestSessionStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Terjadwal',
            self::Active => 'Aktif',
            self::Closed => 'Ditutup',
        };
    }
}
