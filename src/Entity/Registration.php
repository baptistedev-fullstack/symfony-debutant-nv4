<?php

namespace App\Entity;

use App\Registration\RegistrationData;
use App\Registration\TicketType;
use App\Repository\RegistrationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: RegistrationRepository::class)]
class Registration
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $reference;

    #[ORM\Column(length: 100)]
    private string $fullName;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    #[ORM\Column(length: 16, nullable: true)]
    private ?string $phone;

    #[ORM\Column(length: 20, enumType: TicketType::class)]
    private TicketType $ticket;

    #[ORM\Column(length: 12, nullable: true)]
    private ?string $studentCard;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $companions;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * Seul moyen de créer une inscription : les données sont déjà validées.
     */
    private function __construct(RegistrationData $data, \DateTimeImmutable $now)
    {
        $this->reference = Uuid::v4();
        $this->fullName = $data->fullName;
        $this->email = $data->email;
        $this->phone = $data->phone;
        $this->ticket = $data->ticket;
        $this->studentCard = TicketType::Student === $data->ticket ? $data->studentCard : null;
        $this->companions = $data->companions;
        $this->comment = $data->comment;
        $this->createdAt = $now;
    }

    public static function fromData(RegistrationData $data, \DateTimeImmutable $now): self
    {
        return new self($data, $now);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): Uuid
    {
        return $this->reference;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getTicket(): TicketType
    {
        return $this->ticket;
    }

    public function getStudentCard(): ?string
    {
        return $this->studentCard;
    }

    public function getCompanions(): int
    {
        return $this->companions;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
