<?php

namespace App\Tests\Registration;

use App\Entity\Registration;
use App\Registration\RegistrationData;
use App\Registration\TicketType;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RegistrationDataTest extends KernelTestCase
{
    use ResetDatabaseTrait;

    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
        $this->validator = static::getContainer()->get(ValidatorInterface::class);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidData(): iterable
    {
        yield 'nom vide' => [['fullName' => ''], 'fullName', 'Indiquez votre nom.'];
        yield 'nom absent' => [['fullName' => null], 'fullName', 'Indiquez votre nom.'];
        yield 'nom fait d\'espaces' => [['fullName' => "  \u{00A0} "], 'fullName', 'Indiquez votre nom.'];
        yield 'nom trop court' => [['fullName' => 'A'], 'fullName', 'Le nom doit contenir entre 2 et 100 caractères.'];
        yield 'nom trop long' => [['fullName' => str_repeat('a', 101)], 'fullName', 'Le nom doit contenir entre 2 et 100 caractères.'];
        yield 'email vide' => [['email' => ''], 'email', 'Indiquez votre adresse email.'];
        yield 'email mal formé' => [['email' => 'pas-un-email'], 'email', 'Cette adresse email n\'est pas valide.'];
        yield 'email trop long' => [['email' => str_repeat('a', 176).'@b.fr'], 'email', 'Cette adresse email n\'est pas valide.'];
        yield 'tarif absent' => [['ticket' => null], 'ticket', 'Choisissez un tarif.'];
        yield 'carte étudiante absente' => [['ticket' => TicketType::Student, 'studentCard' => null], 'studentCard', 'Indiquez votre numéro de carte étudiante.'];
        yield 'carte étudiante trop courte' => [['ticket' => TicketType::Student, 'studentCard' => 'ABC123'], 'studentCard', 'Le numéro contient 8 à 12 lettres majuscules ou chiffres.'];
        yield 'carte étudiante en minuscules' => [['ticket' => TicketType::Student, 'studentCard' => 'abcd1234'], 'studentCard', 'Le numéro contient 8 à 12 lettres majuscules ou chiffres.'];
        yield 'carte étudiante trop longue' => [['ticket' => TicketType::Student, 'studentCard' => 'ABCD123456789'], 'studentCard', 'Le numéro contient 8 à 12 lettres majuscules ou chiffres.'];
        yield 'accompagnants absents' => [['companions' => null], 'companions', 'Choisissez un nombre entre 0 et 3.'];
        yield 'accompagnants négatifs' => [['companions' => -1], 'companions', 'Choisissez un nombre entre 0 et 3.'];
        yield 'trop d\'accompagnants' => [['companions' => 4], 'companions', 'Choisissez un nombre entre 0 et 3.'];
        yield 'commentaire trop long' => [['comment' => str_repeat('a', 501)], 'comment', 'Le commentaire ne doit pas dépasser 500 caractères.'];
        yield 'conditions refusées' => [['acceptTerms' => false], 'acceptTerms', 'Vous devez accepter les conditions.'];
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('invalidData')]
    public function testInvalidDataIsRejected(array $changes, string $path, string $message): void
    {
        $violations = $this->validator->validate($this->data($changes));

        $this->assertContains($message, $this->messagesAt($violations, $path));
    }

    public function testValidDataIsAccepted(): void
    {
        $this->assertCount(0, $this->validator->validate($this->data()));
    }

    public function testStudentCardIsOptionalForARegularTicket(): void
    {
        $this->assertCount(0, $this->validator->validate($this->data(['ticket' => TicketType::Regular, 'studentCard' => null])));
        $this->assertCount(0, $this->validator->validate($this->data(['ticket' => TicketType::Regular, 'studentCard' => 'pas valide'])));
    }

    public function testDatabaseIsNotQueriedWhenTheInputIsInvalid(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->persist(Registration::fromData($this->data(['email' => 'lea@exemple.fr']), new \DateTimeImmutable()));
        $manager->flush();

        $violations = $this->validator->validate($this->data(['email' => 'lea@exemple.fr', 'fullName' => '']));

        $this->assertCount(1, $violations);
        $this->assertSame('fullName', $violations[0]->getPropertyPath());
    }

    public function testAlreadyRegisteredEmailIsRejectedOnceTheInputIsCorrect(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->persist(Registration::fromData($this->data(['email' => 'lea@exemple.fr']), new \DateTimeImmutable()));
        $manager->flush();

        $violations = $this->validator->validate($this->data(['email' => 'lea@exemple.fr']));

        $this->assertSame(['Cette adresse est déjà inscrite.'], $this->messagesAt($violations, 'email'));
    }

    public function testTooLongEmailWithoutAtSignIsReportedOnce(): void
    {
        $violations = $this->validator->validate($this->data(['email' => str_repeat('a', 190)]));

        $this->assertSame(['Cette adresse email n\'est pas valide.'], $this->messagesAt($violations, 'email'));
    }

    public function testNonBreakingSpacesAreRemovedFromTheEdges(): void
    {
        $data = $this->data(['fullName' => "\u{00A0}Léa Martin\u{00A0}", 'email' => "\u{00A0}Lea@Exemple.FR\u{00A0}"]);

        $this->assertSame('Léa Martin', $data->fullName);
        $this->assertSame('lea@exemple.fr', $data->email);
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function data(array $changes = []): RegistrationData
    {
        $data = new RegistrationData();
        $data->fullName = 'Léa Martin';
        $data->email = 'lea@exemple.fr';
        $data->phone = '+33612345678';
        $data->ticket = TicketType::Regular;
        $data->companions = 1;
        $data->acceptTerms = true;

        foreach ($changes as $property => $value) {
            $data->$property = $value;
        }

        return $data;
    }

    /**
     * @return list<string>
     */
    private function messagesAt(ConstraintViolationListInterface $violations, string $path): array
    {
        $messages = [];
        foreach ($violations as $violation) {
            if ($path === $violation->getPropertyPath()) {
                $messages[] = (string) $violation->getMessage();
            }
        }

        return $messages;
    }
}
