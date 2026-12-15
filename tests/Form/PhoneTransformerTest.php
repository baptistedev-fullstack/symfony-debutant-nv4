<?php

namespace App\Tests\Form;

use App\Form\PhoneTransformer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Exception\TransformationFailedException;

class PhoneTransformerTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function validWritings(): iterable
    {
        yield 'avec espaces' => ['06 12 34 56 78'];
        yield 'avec points' => ['06.12.34.56.78'];
        yield 'sans séparateur' => ['0612345678'];
        yield 'international' => ['+33 6 12 34 56 78'];
        yield 'avec espaces insécables' => ["06\u{00A0}12\u{00A0}34\u{00A0}56\u{00A0}78"];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidWritings(): iterable
    {
        yield 'lettres' => ['abc'];
        yield 'trop court' => ['06 12'];
        yield 'UTF-8 invalide' => ["06 12 34 56 7\xE9"];
        yield 'autre pays' => ['+44 20 7946 0958'];
    }

    #[DataProvider('validWritings')]
    public function testEveryValidWritingGivesTheInternationalNumber(string $writing): void
    {
        $this->assertSame('+33612345678', (new PhoneTransformer())->reverseTransform($writing));
    }

    #[DataProvider('invalidWritings')]
    public function testInvalidWritingIsRefused(string $writing): void
    {
        $this->expectException(TransformationFailedException::class);

        (new PhoneTransformer())->reverseTransform($writing);
    }

    public function testNonStringIsRefused(): void
    {
        $this->expectException(TransformationFailedException::class);

        (new PhoneTransformer())->reverseTransform(['0612345678']);
    }

    public function testEmptyValuesGiveNull(): void
    {
        $transformer = new PhoneTransformer();

        $this->assertNull($transformer->reverseTransform(null));
        $this->assertNull($transformer->reverseTransform(''));
    }

    public function testTransformDisplaysTheFrenchWriting(): void
    {
        $transformer = new PhoneTransformer();

        $this->assertSame('06 12 34 56 78', $transformer->transform('+33612345678'));
        $this->assertSame('', $transformer->transform(null));
    }
}
