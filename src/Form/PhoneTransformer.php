<?php

namespace App\Form;

use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * Numéro français : « 06 12 34 56 78 » à l'écran, « +33612345678 » en base.
 *
 * @implements DataTransformerInterface<string, string>
 */
final class PhoneTransformer implements DataTransformerInterface
{
    public function transform(mixed $value): string
    {
        if (!\is_string($value) || !preg_match('/^\+33(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', $value, $m)) {
            return '';
        }

        return \sprintf('0%s %s %s %s %s', $m[1], $m[2], $m[3], $m[4], $m[5]);
    }

    public function reverseTransform(mixed $value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value)) {
            throw new TransformationFailedException('Un numéro de téléphone est une chaîne.');
        }

        // Espaces (dont insécables), points et tirets sont des séparateurs.
        // Le modificateur /u rend null sur de l'UTF-8 invalide.
        $digits = preg_replace('/[\s.\-]/u', '', $value)
            ?? throw new TransformationFailedException('Numéro de téléphone invalide.');
        if (str_starts_with($digits, '+33')) {
            $digits = '0'.substr($digits, 3);
        }
        if (!preg_match('/^0[1-9]\d{8}$/', $digits)) {
            throw new TransformationFailedException('Numéro de téléphone français invalide.');
        }

        return '+33'.substr($digits, 1);
    }
}
