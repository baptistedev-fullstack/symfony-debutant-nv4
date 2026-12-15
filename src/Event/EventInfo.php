<?php

namespace App\Event;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class EventInfo
{
    public function __construct(
        #[Autowire('%app.event.name%')]
        public string $name,
        #[Autowire('%env(int:APP_EVENT_CAPACITY)%')]
        public int $capacity,
        #[Autowire('%app.event.starts_at%')]
        private string $startsAt,
        #[Autowire('%app.event.closes_at%')]
        private string $closesAt,
    ) {
    }

    public function startsAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->startsAt);
    }

    public function closesAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->closesAt);
    }

    /** La clôture prend effet à l'instant exact de `closesAt`. */
    public function isClosed(\DateTimeImmutable $now): bool
    {
        return $now >= $this->closesAt();
    }
}
