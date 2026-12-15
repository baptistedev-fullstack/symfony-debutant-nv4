<?php

namespace App\Form;

use App\Registration\RegistrationData;
use App\Registration\TicketType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RegistrationType extends AbstractType
{
    private const INVALID = 'Cette valeur n\'est pas valide.';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Le type de `ticket`, `companions` et `acceptTerms` n'est pas écrit :
        // Symfony le devine du type PHP et des contraintes de RegistrationData
        // (liste déroulante pour l'enum, nombre, case à cocher).
        $builder
            ->add('fullName', null, [
                'label' => 'Nom complet',
                // Sequentially masque NotBlank et Length au devineur de types.
                'required' => true,
                'attr' => ['maxlength' => 100],
                'invalid_message' => self::INVALID,
            ])
            ->add('email', null, [
                'label' => 'Adresse email',
                'invalid_message' => self::INVALID,
            ])
            ->add('phone', PhoneType::class, [
                'label' => 'Téléphone',
                'required' => false,
                'help' => 'Facultatif. Exemple : 06 12 34 56 78.',
            ])
            ->add('ticket', null, [
                'label' => 'Tarif',
                'required' => true,
                'placeholder' => false,
                'choice_label' => static fn (TicketType $ticket): string => $ticket->label(),
                'invalid_message' => 'Choisissez un tarif.',
            ])
            ->add('studentCard', null, [
                'label' => 'Numéro de carte étudiante',
                'help' => 'Uniquement pour le tarif étudiant.',
                'invalid_message' => self::INVALID,
            ])
            ->add('companions', null, [
                'label' => 'Nombre d\'accompagnants',
                'help' => 'De 0 à 3 personnes.',
                'invalid_message' => 'Choisissez un nombre entre 0 et 3.',
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'invalid_message' => self::INVALID,
            ])
            ->add('acceptTerms', null, [
                'label' => 'J\'accepte les conditions',
                'invalid_message' => self::INVALID,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RegistrationData::class,
            'csrf_message' => 'Le formulaire a expiré, réessayez.',
            'extra_fields_message' => 'Le formulaire est invalide.',
            'invalid_message' => 'Le formulaire est invalide.',
        ]);
    }
}
