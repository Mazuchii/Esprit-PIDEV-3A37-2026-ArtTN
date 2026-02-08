<?php

namespace App\Controller;

use App\Entity\OfferJob;
use App\Form\OfferJobType;
use App\Repository\OfferJobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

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
    public function show(OfferJob $offerJob): Response
    {
        return $this->render('offer_job/show.html.twig', [
            'offer_job' => $offerJob,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_offer_job_edit', methods: ['GET', 'POST'])]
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
    public function delete(Request $request, OfferJob $offerJob, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$offerJob->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($offerJob);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_offer_job_index', [], Response::HTTP_SEE_OTHER);
    }
}
