<?php

namespace App\Registration;

enum TicketType: string
{
    case Regular = 'regular';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Tarif normal',
            self::Student => 'Tarif étudiant',
        };
    }
}
