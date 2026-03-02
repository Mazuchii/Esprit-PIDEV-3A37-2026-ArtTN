<?php

namespace App\Controller;

use App\Entity\Sponsor;
use App\Form\SponsorType;
use App\Repository\EvenementRepository;
use App\Repository\PackRepository;
use App\Repository\SponsorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/sponsor')]
final class SponsorController extends AbstractController
{
    #[Route(name: 'app_sponsor_index', methods: ['GET'])]
    public function index(SponsorRepository $sponsorRepository): Response
    {
        return $this->render('sponsor/index.html.twig', [
            'sponsors' => $sponsorRepository->findAll(),
        ]);
    }

    #[Route('/pdf', name: 'app_sponsor_pdf', methods: ['GET'])]
    public function pdfExport(SponsorRepository $sponsorRepository): Response
    {
        $sponsors = $sponsorRepository->findAll();

        // Configure Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);

        // Generate HTML content
        $html = $this->renderView('sponsor/pdf.html.twig', [
            'sponsors' => $sponsors,
        ]);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Return PDF response
        return new Response(
            $dompdf->output(),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="sponsors.pdf"'
            ]
        );
    }

    #[Route('/new', name: 'app_sponsor_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        EvenementRepository $evenementRepository,
        PackRepository $packRepository
    ): Response
    {
        $sponsor = new Sponsor();
        $form = $this->createForm(SponsorType::class, $sponsor);
        $form->handleRequest($request);

        $evenementId = $request->query->getInt('evenement');
        $packId = $request->query->getInt('pack');
        $donLibre = filter_var($request->query->get('libre', false), FILTER_VALIDATE_BOOL);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($sponsor->getDateCreation() === null) {
                $sponsor->setDateCreation(new \DateTimeImmutable('now'));
            }

            if ($sponsor->getStatut() === null || trim($sponsor->getStatut()) === '') {
                $sponsor->setStatut('actif');
            }

            $entityManager->persist($sponsor);
            $entityManager->flush();

            $redirectParams = [
                'sponsor' => $sponsor->getId(),
            ];

            if ($evenementId > 0 && $evenementRepository->find($evenementId) !== null) {
                $redirectParams['evenement'] = $evenementId;
            }

            if ($packId > 0 && !$donLibre && $packRepository->find($packId) !== null) {
                $redirectParams['pack'] = $packId;
            }

            if ($donLibre) {
                $redirectParams['libre'] = '1';
            }

            return $this->redirectToRoute('app_don_new', $redirectParams, Response::HTTP_SEE_OTHER);
        }

        return $this->render('sponsor/new.html.twig', [
            'sponsor' => $sponsor,
            'form' => $form,
        ]);
    }

    #[Route('/validate-field', name: 'app_sponsor_validate_field', methods: ['POST'])]
    public function validateField(Request $request, ValidatorInterface $validator): JsonResponse
    {
        $field = $request->request->get('field');
        $value = $request->request->get('value');

        if (!$field) {
            return new JsonResponse(['errors' => ['Champ invalide']], Response::HTTP_BAD_REQUEST);
        }

        // Validate the single property value using the validator
        $violations = $validator->validatePropertyValue(\App\Entity\Sponsor::class, (string)$field, $value);

        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = $violation->getMessage();
        }

        return new JsonResponse(['errors' => $errors]);
    }

    #[Route('/{id}', name: 'app_sponsor_show', methods: ['GET'])]
    public function show(Sponsor $sponsor): Response
    {
        return $this->render('sponsor/show.html.twig', [
            'sponsor' => $sponsor,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_sponsor_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Sponsor $sponsor, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SponsorType::class, $sponsor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_sponsor_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sponsor/edit.html.twig', [
            'sponsor' => $sponsor,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_sponsor_delete', methods: ['POST'])]
    public function delete(Request $request, Sponsor $sponsor, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$sponsor->getId(), $request->getPayload()->getString('_token'))) {
            // Delete all associated donations first
            foreach ($sponsor->getDons() as $don) {
                $entityManager->remove($don);
            }
            
            // Then delete the sponsor
            $entityManager->remove($sponsor);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'sponsor'], Response::HTTP_SEE_OTHER);
    }
}

