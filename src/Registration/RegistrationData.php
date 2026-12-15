<?php

namespace App\Registration;

class RegistrationData
{
    public ?string $fullName = null {
        set(?string $value) => null === $value ? null : trim($value);
    }

    public ?string $email = null {
        set(?string $value) => null === $value ? null : mb_strtolower(trim($value));
    }

    public ?string $phone = null;

    public ?TicketType $ticket = TicketType::Regular;

    public ?string $studentCard = null;

    public ?int $companions = 0;

    public ?string $comment = null;

    public bool $acceptTerms = false;
}
