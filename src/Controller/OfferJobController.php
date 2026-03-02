<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\OfferJob;
use App\Form\OfferJobType;
use App\Repository\OfferJobRepository;
use App\Repository\DemandeJobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/offer/job')]
final class OfferJobController extends AbstractController
{
    #[Route(name: 'app_offer_job_index', methods: ['GET'])]
    public function index(OfferJobRepository $offerJobRepository): Response
    {
        return $this->render('offer_job/index.html.twig', [
            'offer_jobs' => $offerJobRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_offer_job_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $offerJob = new OfferJob();
        $form = $this->createForm(OfferJobType::class, $offerJob);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($offerJob);
            $entityManager->flush();

            return $this->redirectToRoute('app_offer_job_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('offer_job/new.html.twig', [
            'offer_job' => $offerJob,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_offer_job_show', methods: ['GET'])]
    public function show(OfferJob $offerJob, DemandeJobRepository $demandeJobRepository): Response
    {
        $userApplication = null;
        $user = $this->getUser();
        
        // Check if current user has already applied to this offer
        if ($user instanceof User) {
            $userApplication = $demandeJobRepository->findOneBy([
                'candidat_id' => (string)$user->getId(),
                'offre' => $offerJob
            ]);
        }
        
        return $this->render('offer_job/show.html.twig', [
            'offer_job' => $offerJob,
            'user_application' => $userApplication,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_offer_job_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, OfferJob $offerJob, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(OfferJobType::class, $offerJob);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_offer_job_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('offer_job/edit.html.twig', [
            'offer_job' => $offerJob,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_offer_job_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, OfferJob $offerJob, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$offerJob->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($offerJob);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_offer_job_index', [], Response::HTTP_SEE_OTHER);
    }
}
