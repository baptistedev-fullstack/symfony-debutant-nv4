<?php

namespace App\Registration;

use App\Entity\Registration;
use App\Validator\SeatsAvailable;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Les contraintes du groupe « Database » ne sont évaluées que si toutes les
 * autres contraintes de cette classe passent. Une erreur de conversion ou de
 * jeton CSRF appartient au formulaire : elle n'empêche pas leur évaluation.
 */
#[Assert\GroupSequence(['RegistrationData', 'Database'])]
#[UniqueEntity(fields: ['email'], entityClass: Registration::class, message: 'Cette adresse est déjà inscrite.', groups: ['Database'])]
#[SeatsAvailable(groups: ['Database'])]
class RegistrationData
{
    // Sequentially : un nom vide n'affiche que « Indiquez votre nom. », pas aussi la longueur.
    #[Assert\Sequentially([
        new Assert\NotBlank(message: 'Indiquez votre nom.'),
        new Assert\Length(min: 2, max: 100, minMessage: 'Le nom doit contenir entre 2 et 100 caractères.', maxMessage: 'Le nom doit contenir entre 2 et 100 caractères.'),
    ])]
    public ?string $fullName = null {
        set(?string $value) => null === $value ? null : mb_trim($value);
    }

    // Sequentially : une adresse invalide et trop longue ne donne qu'un message.
    #[Assert\Sequentially([
        new Assert\NotBlank(message: 'Indiquez votre adresse email.'),
        new Assert\Email(message: 'Cette adresse email n\'est pas valide.'),
        new Assert\Length(max: 180, maxMessage: 'Cette adresse email n\'est pas valide.'),
    ])]
    public ?string $email = null {
        set(?string $value) => null === $value ? null : mb_strtolower(mb_trim($value));
    }

    public ?string $phone = null;

    #[Assert\NotNull(message: 'Choisissez un tarif.')]
    public ?TicketType $ticket = TicketType::Regular;

    #[Assert\When(
        expression: static function (self $data): bool {
            return TicketType::Student === $data->ticket;
        },
        constraints: [
            new Assert\NotBlank(message: 'Indiquez votre numéro de carte étudiante.'),
            new Assert\Regex(pattern: '/^[A-Z0-9]{8,12}$/', message: 'Le numéro contient 8 à 12 lettres majuscules ou chiffres.'),
        ],
    )]
    public ?string $studentCard = null;

    #[Assert\NotNull(message: 'Choisissez un nombre entre 0 et 3.')]
    #[Assert\Range(min: 0, max: 3, notInRangeMessage: 'Choisissez un nombre entre 0 et 3.')]
    public ?int $companions = 0;

    #[Assert\Length(max: 500, maxMessage: 'Le commentaire ne doit pas dépasser 500 caractères.')]
    public ?string $comment = null;

    #[Assert\IsTrue(message: 'Vous devez accepter les conditions.')]
    public bool $acceptTerms = false;
}
