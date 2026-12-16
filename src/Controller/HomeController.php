<?php

namespace App\Controller;

use App\Event\EventInfo;
use App\Repository\RegistrationRepository;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(EventInfo $event, RegistrationRepository $registrations, ClockInterface $clock): Response
    {
        return $this->render('home/index.html.twig', [
            'event' => $event,
            'remaining' => max(0, $event->capacity - $registrations->countTakenSeats()),
            'closed' => $event->isClosed(\DateTimeImmutable::createFromInterface($clock->now())),
        ]);
    }
}
