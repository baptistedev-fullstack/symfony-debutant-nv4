<?php

namespace App\Controller;

use App\Entity\Registration;
use App\Registration\CancellationData;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class CancellationController extends AbstractController
{
    private const NO_MATCH = 'Aucune inscription ne correspond à ces informations.';

    /**
     * Annuler reste possible après la clôture des inscriptions. Seul un POST
     * (avec jeton CSRF) supprime : un GET ne fait qu'afficher le formulaire.
     */
    #[Route('/annulation', name: 'app_cancellation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $manager): Response
    {
        $data = new CancellationData();
        if ($request->isMethod('GET')) {
            $data->reference = $this->referenceFromQuery($request);
        }

        $form = $this->createForm(CancellationData::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Une seule requête sur les deux critères, et un seul message d'échec :
            // on ne révèle pas si une référence ou une adresse est inscrite.
            $registration = $manager->getRepository(Registration::class)->findOneBy([
                'reference' => Uuid::fromString($data->reference),
                'email' => $data->email,
            ]);

            if (null === $registration) {
                $form->addError(new FormError(self::NO_MATCH));
            } else {
                $manager->remove($registration);
                $manager->flush();
                $this->addFlash('success', 'Votre inscription est annulée.');

                return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('cancellation/new.html.twig', ['form' => $form]);
    }

    /**
     * `?reference=` vient de l'extérieur : seule une chaîne en UTF-8 valide,
     * courte et sans caractère de contrôle préremplit le champ (Twig l'échappe).
     */
    private function referenceFromQuery(Request $request): ?string
    {
        $value = $request->query->all()['reference'] ?? null;

        if (!\is_string($value) || \strlen($value) > 100 || !mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return null;
        }

        return $value;
    }
}
