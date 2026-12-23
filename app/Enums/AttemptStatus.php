<?php

namespace App\Enums;

enum AttemptStatus: string
{
    case Verified = 'verified';
    case ProfileCompleted = 'profile_completed';
    case Consented = 'consented';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Scored = 'scored';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Verified => 'Terverifikasi',
            self::ProfileCompleted => 'Profil Lengkap',
            self::Consented => 'Menyetujui Aturan',
            self::InProgress => 'Sedang Mengerjakan',
            self::Submitted => 'Terkumpul',
            self::Scored => 'Dinilai',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function isFinished(): bool
    {
        return in_array($this, [self::Submitted, self::Scored, self::Expired], true);
    }
}
