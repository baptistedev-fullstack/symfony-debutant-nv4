<?php

namespace App\Tests\Event;

use App\Event\EventInfo;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class EventInfoTest extends KernelTestCase
{
    public function testEventComesFromTheConfiguration(): void
    {
        $event = static::getContainer()->get(EventInfo::class);

        $this->assertSame('Soirée Symfony', $event->name);
        $this->assertSame(50, $event->capacity);
        $this->assertEquals(new \DateTimeImmutable('2030-06-14T18:30:00+02:00'), $event->startsAt());
        $this->assertSame('2030-06-14 18:30 +02:00', $event->startsAt()->format('Y-m-d H:i P'));
    }

    public function testRegistrationClosesAtTheExactTime(): void
    {
        $event = static::getContainer()->get(EventInfo::class);

        $this->assertFalse($event->isClosed(new \DateTimeImmutable('2030-06-13T23:58:59+02:00')));
        $this->assertTrue($event->isClosed(new \DateTimeImmutable('2030-06-13T23:59:00+02:00')));
        $this->assertTrue($event->isClosed(new \DateTimeImmutable('2030-06-13T21:59:00+00:00')));
    }
}
