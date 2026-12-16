<?php

namespace App\Form;

use App\Registration\RegistrationData;
use App\Registration\TicketType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RegistrationType extends AbstractType
{
    private const INVALID = PlainTextTransformer::MESSAGE;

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
            // Type écrit : Sequentially masque Email au devineur de types.
            ->add('email', EmailType::class, [
                'label' => 'Adresse email',
                'required' => true,
                'attr' => ['maxlength' => 180],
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
                'help' => 'Uniquement pour le tarif étudiant : 8 à 12 lettres majuscules ou chiffres.',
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
                'help' => 'Vous acceptez que ces informations servent à gérer votre inscription. Ce projet est un exercice : aucune donnée n\'est utilisée.',
                'invalid_message' => self::INVALID,
            ])
        ;

        $builder->get('companions')->addViewTransformer(new StrictIntegerTransformer());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RegistrationData::class,
            'csrf_message' => 'Le formulaire a expiré, réessayez.',
            'extra_fields_message' => 'Le formulaire est invalide.',
            'invalid_message' => 'Le formulaire est invalide.',
            'post_max_size_message' => 'Le formulaire envoyé est trop volumineux.',
        ]);
    }
}
