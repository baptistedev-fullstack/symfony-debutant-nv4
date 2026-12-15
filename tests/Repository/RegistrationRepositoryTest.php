<?php

namespace App\Tests\Repository;

use App\Entity\Registration;
use App\Registration\RegistrationData;
use App\Registration\TicketType;
use App\Repository\RegistrationRepository;
use App\Tests\ResetDatabaseTrait;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class RegistrationRepositoryTest extends KernelTestCase
{
    use ResetDatabaseTrait;

    private EntityManagerInterface $entityManager;
    private RegistrationRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->repository = static::getContainer()->get(RegistrationRepository::class);
    }

    public function testCountTakenSeatsOnEmptyTable(): void
    {
        $this->assertSame(0, $this->repository->countTakenSeats());
    }

    public function testCountTakenSeatsAddsCompanions(): void
    {
        $this->entityManager->persist($this->registration('lea@exemple.fr', companions: 0));
        $this->entityManager->persist($this->registration('tom@exemple.fr', companions: 2));
        $this->entityManager->flush();

        $this->assertSame(4, $this->repository->countTakenSeats());
    }

    public function testEmailIsUniqueInTheDatabase(): void
    {
        $this->entityManager->persist($this->registration('lea@exemple.fr'));
        $this->entityManager->persist($this->registration('lea@exemple.fr'));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->entityManager->flush();
    }

    public function testStudentCardIsDroppedForARegularTicket(): void
    {
        $registration = $this->registration('lea@exemple.fr', ticket: TicketType::Regular, studentCard: 'ABC12345');

        $this->assertNull($registration->getStudentCard());
    }

    public function testStudentCardIsKeptForAStudentTicket(): void
    {
        $registration = $this->registration('lea@exemple.fr', ticket: TicketType::Student, studentCard: 'ABC12345');

        $this->assertSame('ABC12345', $registration->getStudentCard());
    }

    public function testReferencesAreDifferent(): void
    {
        $first = $this->registration('lea@exemple.fr');
        $second = $this->registration('tom@exemple.fr');

        $this->assertFalse($first->getReference()->equals($second->getReference()));
    }

    private function registration(
        string $email,
        int $companions = 0,
        TicketType $ticket = TicketType::Regular,
        ?string $studentCard = null,
    ): Registration {
        $data = new RegistrationData();
        $data->fullName = 'Léa Martin';
        $data->email = $email;
        $data->ticket = $ticket;
        $data->studentCard = $studentCard;
        $data->companions = $companions;
        $data->acceptTerms = true;

        return Registration::fromData($data, new \DateTimeImmutable('2030-01-01T10:00:00+01:00'));
    }
}
