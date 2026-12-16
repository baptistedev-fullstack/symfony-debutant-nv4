<?php

namespace App\Validator;

use App\Event\EventInfo;
use App\Registration\RegistrationData;
use App\Repository\RegistrationRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class SeatsAvailableValidator extends ConstraintValidator
{
    public function __construct(
        private readonly EventInfo $event,
        private readonly RegistrationRepository $registrations,
    ) {
    }

    /**
     * @param SeatsAvailable $constraint
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof SeatsAvailable) {
            throw new UnexpectedTypeException($constraint, SeatsAvailable::class);
        }
        if (!$value instanceof RegistrationData) {
            throw new UnexpectedTypeException($value, RegistrationData::class);
        }
        // Un nombre d'accompagnants absent est déjà signalé par sa propre contrainte.
        if (null === $value->companions) {
            return;
        }

        $remaining = $this->event->capacity - $this->registrations->countTakenSeats();

        if ($remaining <= 0) {
            $this->context->buildViolation($constraint->fullMessage)
                ->atPath('companions')
                ->addViolation();
        } elseif (1 + $value->companions > $remaining) {
            $this->context->buildViolation($constraint->notEnoughMessage)
                ->setParameter('{{ remaining }}', (string) $remaining)
                ->atPath('companions')
                ->addViolation();
        }
    }
}
