<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Pack;
use App\Form\PackType;
use App\Repository\EvenementRepository;
use App\Repository\PackRepository;
use App\Repository\SponsorRepository;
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
    #[Route('/packs/new', name: 'app_dashboard_pack_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, EvenementRepository $evenementRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $pack = new Pack();
        $form = $this->createForm(PackType::class, $pack);
        $form->handleRequest($request);
        $evenements = $evenementRepository->findBy([], ['titre' => 'ASC']);

        if ($form->isSubmitted() && $form->isValid()) {
            $eventId = (int) $request->request->get('event_id');
            $evenement = $eventId > 0 ? $evenementRepository->find($eventId) : null;

            if (!$evenement) {
                $this->addFlash('error', 'Veuillez selectionner un evenement.');
            } else {
                $pack->setEvenement($evenement);
                $entityManager->persist($pack);
                $entityManager->flush();
                return $this->redirectToRoute('app_dashboard_packs_catalog');
            }
        }

        return $this->render('dashboard/event_packs.html.twig', [
            'evenement' => null,
            'evenements' => $evenements,
            'selected_event_id' => (int) $request->request->get('event_id'),
            'form' => $form->createView(),
        ]);
    }

    #[Route('/packs', name: 'app_dashboard_packs_catalog', methods: ['GET'])]
    public function catalog(PackRepository $packRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $packs = $packRepository->findAllOrderedForDashboard();
        $amounts = array_map(fn (Pack $pack): float => (float) ($pack->getMontant() ?? 0), $packs);
        $categories = array_values(array_unique(array_filter(array_map(
            fn (Pack $pack): ?string => $pack->getEvenement()?->getCategorie(),
            $packs
        ))));
        sort($categories);

        return $this->render('dashboard/packs_catalog.html.twig', [
            'packs' => $packs,
            'categories' => $categories,
            'total_packs' => count($packs),
            'average_pack_price' => count($amounts) > 0 ? array_sum($amounts) / count($amounts) : 0,
            'highest_pack_price' => count($amounts) > 0 ? max($amounts) : 0,
        ]);
    }

    #[Route('/packs/{packId}/edit', name: 'app_dashboard_pack_edit', methods: ['GET', 'POST'])]
    public function editPack(int $packId, Request $request, EntityManagerInterface $entityManager, EvenementRepository $evenementRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $pack = $entityManager->getRepository(Pack::class)->find($packId);
        if (!$pack) {
            throw $this->createNotFoundException('Pack introuvable.');
        }

        $form = $this->createForm(PackType::class, $pack);
        $form->handleRequest($request);
        $evenements = $evenementRepository->findBy([], ['titre' => 'ASC']);

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedEventId = (int) $request->request->get('event_id', $pack->getEvenement()?->getId() ?? 0);
            $selectedEvent = $selectedEventId > 0 ? $evenementRepository->find($selectedEventId) : null;
            $pack->setEvenement($selectedEvent);
            $entityManager->flush();

            return $this->redirectToRoute('app_dashboard_packs_catalog');
        }

        return $this->render('dashboard/event_packs.html.twig', [
            'evenement' => $pack->getEvenement(),
            'evenements' => $evenements,
            'selected_event_id' => $pack->getEvenement()?->getId() ?? 0,
            'pack' => $pack,
            'is_edit' => true,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/packs/{packId}/delete', name: 'app_dashboard_pack_delete', methods: ['POST'])]
    public function deletePack(int $packId, Request $request, EntityManagerInterface $entityManager, SponsorRepository $sponsorRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $pack = $entityManager->getRepository(Pack::class)->find($packId);
        if (!$pack) {
            throw $this->createNotFoundException('Pack introuvable.');
        }

        if ($this->isCsrfTokenValid('delete_pack' . $pack->getId(), $request->request->get('_token'))) {
            $sponsorRepository->detachPack($pack);
            $entityManager->remove($pack);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard_packs_catalog');
    }

    #[Route('/{id}/packs', name: 'app_dashboard_event_packs', methods: ['GET', 'POST'])]
    public function index(Evenement $evenement, Request $request, EntityManagerInterface $entityManager, PackRepository $packRepository, EvenementRepository $evenementRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $pack = new Pack();
        $pack->setEvenement($evenement);
        $form = $this->createForm(PackType::class, $pack);
        $form->handleRequest($request);
        $evenements = $evenementRepository->findBy([], ['titre' => 'ASC']);

        if ($form->isSubmitted() && $form->isValid()) {
            $eventId = (int) $request->request->get('event_id', $evenement->getId());
            $selectedEvent = $eventId > 0 ? $evenementRepository->find($eventId) : $evenement;
            $pack->setEvenement($selectedEvent);
            $entityManager->persist($pack);
            $entityManager->flush();
            return $this->redirectToRoute('app_dashboard_packs_catalog');
        }

        return $this->render('dashboard/event_packs.html.twig', [
            'evenement' => $evenement,
            'evenements' => $evenements,
            'selected_event_id' => $evenement->getId(),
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
    public function edit(int $eventId, int $packId, Request $request, EntityManagerInterface $entityManager, EvenementRepository $evenementRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $evenement = $entityManager->getRepository(Evenement::class)->find($eventId);
        $pack = $entityManager->getRepository(Pack::class)->find($packId);

        if (!$evenement || !$pack || $pack->getEvenement()?->getId() !== $evenement->getId()) {
            throw $this->createNotFoundException('Pack introuvable pour cet événement.');
        }

        $form = $this->createForm(PackType::class, $pack);
        $form->handleRequest($request);
        $evenements = $evenementRepository->findBy([], ['titre' => 'ASC']);

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedEventId = (int) $request->request->get('event_id', $evenement->getId());
            $selectedEvent = $selectedEventId > 0 ? $evenementRepository->find($selectedEventId) : $evenement;
            $pack->setEvenement($selectedEvent);
            $entityManager->flush();
            return $this->redirectToRoute('app_dashboard_packs_catalog');
        }

        return $this->render('dashboard/event_packs.html.twig', [
            'evenement' => $evenement,
            'evenements' => $evenements,
            'selected_event_id' => $pack->getEvenement()?->getId() ?? $evenement->getId(),
            'pack' => $pack,
            'is_edit' => true,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{eventId}/packs/{packId}/delete', name: 'app_dashboard_event_pack_delete', methods: ['POST'])]
    public function delete(int $eventId, int $packId, Request $request, EntityManagerInterface $entityManager, SponsorRepository $sponsorRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $evenement = $entityManager->getRepository(Evenement::class)->find($eventId);
        $pack = $entityManager->getRepository(Pack::class)->find($packId);

        if (!$evenement || !$pack || $pack->getEvenement()?->getId() !== $evenement->getId()) {
            throw $this->createNotFoundException('Pack introuvable pour cet événement.');
        }

        if ($this->isCsrfTokenValid('delete_pack' . $pack->getId(), $request->request->get('_token'))) {
            $sponsorRepository->detachPack($pack);
            $entityManager->remove($pack);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard_packs_catalog');
    }
}
