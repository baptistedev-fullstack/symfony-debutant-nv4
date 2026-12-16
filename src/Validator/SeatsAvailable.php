<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * Vérifie qu'il reste assez de places pour l'inscrit et ses accompagnants.
 * Contrainte de classe : le calcul dépend de la capacité et des inscriptions.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class SeatsAvailable extends Constraint
{
    public string $fullMessage = 'L\'événement est complet.';
    public string $notEnoughMessage = 'Il ne reste que {{ remaining }} place(s).';

    public function getTargets(): string|array
    {
        return self::CLASS_CONSTRAINT;
    }
}
