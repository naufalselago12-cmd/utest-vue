<?php

namespace App\Enums;

enum ModuleStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case TimedOut = 'timed_out';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Dimulai',
            self::InProgress => 'Sedang Dikerjakan',
            self::Completed => 'Selesai',
            self::TimedOut => 'Waktu Habis',
        };
    }

    public function isFinished(): bool
    {
        return in_array($this, [self::Completed, self::TimedOut], true);
    }
}
