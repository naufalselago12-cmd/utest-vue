<?php

namespace App\Enums;

enum InvitationStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Opened = 'opened';
    case Used = 'used';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Dikirim',
            self::Sent => 'Terkirim',
            self::Opened => 'Dibuka',
            self::Used => 'Digunakan',
            self::Revoked => 'Dicabut',
        };
    }
}
