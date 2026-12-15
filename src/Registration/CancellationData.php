<?php

namespace App\Registration;

use App\Form\PlainTextTransformer;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formulaire d'annulation décrit par des attributs : cette classe est à la
 * fois les données et la définition du formulaire (pas de classe *Type).
 */
#[AsFormType(options: [
    'csrf_message' => 'Le formulaire a expiré, réessayez.',
    'extra_fields_message' => 'Le formulaire est invalide.',
    'invalid_message' => 'Le formulaire est invalide.',
    'post_max_size_message' => 'Le formulaire envoyé est trop volumineux.',
])]
class CancellationData
{
    #[FormField(type: TextType::class, options: [
        'label' => 'Référence',
        'help' => 'Indiquée sur la page de confirmation de votre inscription.',
        'required' => true,
        'attr' => ['maxlength' => 36, 'autocomplete' => 'off', 'spellcheck' => 'false'],
        'invalid_message' => PlainTextTransformer::MESSAGE,
    ])]
    #[Assert\Sequentially([
        new Assert\NotBlank(message: 'Indiquez votre référence.'),
        new Assert\Uuid(versions: [Assert\Uuid::V4_RANDOM], message: 'Cette référence n\'est pas valide.'),
    ])]
    public ?string $reference = null {
        set(?string $value) => null === $value ? null : mb_trim($value);
    }

    // Même normalisation que RegistrationData : « Lea@Exemple.FR » retrouve « lea@exemple.fr ».
    #[FormField(type: EmailType::class, options: [
        'label' => 'Adresse email',
        'required' => true,
        'attr' => ['maxlength' => 180],
        'invalid_message' => PlainTextTransformer::MESSAGE,
    ])]
    #[Assert\Sequentially([
        new Assert\NotBlank(message: 'Indiquez votre adresse email.'),
        new Assert\Email(message: 'Cette adresse email n\'est pas valide.'),
        new Assert\Length(max: 180, maxMessage: 'Cette adresse email n\'est pas valide.'),
    ])]
    public ?string $email = null {
        set(?string $value) => null === $value ? null : mb_strtolower(mb_trim($value));
    }
}
