<?php

namespace App\Form;

use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Posé sur un IntegerType : celui-ci refuse « 1.5 » mais tronque « 1,5 » en 1.
 * Ce transformateur s'exécute d'abord et ne laisse passer que des chiffres.
 *
 * @implements DataTransformerInterface<mixed, mixed>
 */
final class StrictIntegerTransformer implements DataTransformerInterface
{
    public function transform(mixed $value): mixed
    {
        return $value;
    }

    public function reverseTransform(mixed $value): mixed
    {
        if (null === $value || '' === $value) {
            return $value;
        }
        if (!\is_string($value) || !preg_match('/^-?\d{1,6}$/D', $value)) {
            throw new TransformationFailedException('Un nombre entier est attendu.');
        }

        return $value;
    }
}
