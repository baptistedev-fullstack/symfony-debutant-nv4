<?php

namespace App\Controller;

use App\Entity\Registration;
use App\Event\EventInfo;
use App\Form\RegistrationType;
use App\Registration\RegistrationData;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Lock;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Uid\Uuid;

final class RegistrationController extends AbstractController
{
    /**
     * Les envois passent un par un : le comptage des places et l'enregistrement
     * ne peuvent pas se croiser. L'index unique sur `email` reste la dernière protection.
     */
    #[Route('/inscription', name: 'app_registration_new', methods: ['GET', 'POST'])]
    #[Lock('event-registration', methods: 'POST', blocking: true)]
    public function new(Request $request, EventInfo $event, ClockInterface $clock, EntityManagerInterface $manager): Response
    {
        $now = \DateTimeImmutable::createFromInterface($clock->now());

        if ($event->isClosed($now)) {
            return $this->render('registration/closed.html.twig', ['event' => $event], new Response(
                status: $request->isMethod('POST') ? Response::HTTP_FORBIDDEN : Response::HTTP_OK,
            ));
        }

        $form = $this->createForm(RegistrationType::class, new RegistrationData());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $registration = Registration::fromData($form->getData(), $now);
            $manager->persist($registration);
            $manager->flush();

            return $this->redirectToRoute('app_registration_show', [
                'reference' => $registration->getReference(),
            ], Response::HTTP_SEE_OTHER);
        }

        return $this->render('registration/new.html.twig', ['event' => $event, 'form' => $form]);
    }

    #[Route('/inscription/{reference}', name: 'app_registration_show', requirements: ['reference' => Requirement::UUID_V4], methods: ['GET'])]
    public function show(Uuid $reference, EntityManagerInterface $manager): Response
    {
        $registration = $manager->getRepository(Registration::class)->findOneBy(['reference' => $reference])
            ?? throw $this->createNotFoundException();

        return $this->render('registration/show.html.twig', ['registration' => $registration]);
    }
}
