<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Pack;
use App\Form\PackType;
use App\Repository\PackRepository;
use App\Service\PackAiGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard/events')]
final class EventPackController extends AbstractController
{
    #[Route('/{id}/packs', name: 'app_dashboard_event_packs', methods: ['GET', 'POST'])]
    public function index(Evenement $evenement, Request $request, EntityManagerInterface $entityManager, PackRepository $packRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $pack = new Pack();
        $pack->setEvenement($evenement);
        $form = $this->createForm(PackType::class, $pack);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($pack);
            $entityManager->flush();
            $this->addFlash('success', 'Pack ajouté pour cet événement.');

            return $this->redirectToRoute('app_dashboard_event_packs', ['id' => $evenement->getId()]);
        }

        return $this->render('dashboard/event_packs.html.twig', [
            'evenement' => $evenement,
            'packs' => $packRepository->findByEvenementOrdered($evenement),
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/packs/ai-generate', name: 'app_dashboard_event_pack_ai_generate', methods: ['GET'])]
    public function generateWithAi(
        Evenement $evenement,
        Request $request,
        PackAiGeneratorService $packAiGeneratorService
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $budgetParam = $request->query->get('budget');
        $budget = is_numeric($budgetParam) ? (float) $budgetParam : null;
        $result = $packAiGeneratorService->generateForEvent($evenement, $budget);

        if (!($result['success'] ?? false)) {
            return $this->json([
                'success' => false,
                'error' => (string) ($result['error'] ?? 'Generation IA indisponible.'),
            ], 500);
        }

        return $this->json([
            'success' => true,
            'packs' => $result['packs'] ?? [],
        ]);
    }

    #[Route('/{eventId}/packs/{packId}/edit', name: 'app_dashboard_event_pack_edit', methods: ['GET', 'POST'])]
    public function edit(int $eventId, int $packId, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $evenement = $entityManager->getRepository(Evenement::class)->find($eventId);
        $pack = $entityManager->getRepository(Pack::class)->find($packId);

        if (!$evenement || !$pack || $pack->getEvenement()?->getId() !== $evenement->getId()) {
            throw $this->createNotFoundException('Pack introuvable pour cet événement.');
        }

        $form = $this->createForm(PackType::class, $pack);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Pack modifié avec succès.');

            return $this->redirectToRoute('app_dashboard_event_packs', ['id' => $evenement->getId()]);
        }

        return $this->render('dashboard/event_pack_edit.html.twig', [
            'evenement' => $evenement,
            'pack' => $pack,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{eventId}/packs/{packId}/delete', name: 'app_dashboard_event_pack_delete', methods: ['POST'])]
    public function delete(int $eventId, int $packId, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $evenement = $entityManager->getRepository(Evenement::class)->find($eventId);
        $pack = $entityManager->getRepository(Pack::class)->find($packId);

        if (!$evenement || !$pack || $pack->getEvenement()?->getId() !== $evenement->getId()) {
            throw $this->createNotFoundException('Pack introuvable pour cet événement.');
        }

        if ($this->isCsrfTokenValid('delete_pack' . $pack->getId(), $request->request->get('_token'))) {
            foreach ($pack->getDons() as $don) {
                $don->setPack(null);
            }

            $entityManager->remove($pack);
            $entityManager->flush();
            $this->addFlash('success', 'Pack supprimé avec succès.');
        } else {
            $this->addFlash('error', 'Token CSRF invalide.');
        }

        return $this->redirectToRoute('app_dashboard_event_packs', ['id' => $evenement->getId()]);
    }
}
