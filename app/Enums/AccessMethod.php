<?php

namespace App\Enums;

enum AccessMethod: string
{
    case Invitation = 'invitation';
    case Code = 'code';

    public function label(): string
    {
        return match ($this) {
            self::Invitation => 'By Invitation',
            self::Code => 'By Code',
        };
    }
}
