<?php

namespace App\Enum;

enum CheckInStatus: string
{
    case VALIDE = 'VALIDE';
    case INVALIDE = 'INVALIDE';
    case DEJA_UTILISE = 'DEJA_UTILISE';

    public static function choices(): array
    {
        return array_combine(
            array_map(static fn (self $status) => $status->value, self::cases()),
            self::cases(),
        );
    }
}
