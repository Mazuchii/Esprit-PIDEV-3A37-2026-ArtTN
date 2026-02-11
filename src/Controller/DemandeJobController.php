<?php

namespace App\Controller;

use App\Entity\DemandeJob;
use App\Form\DemandeJobType;
use App\Repository\DemandeJobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use App\Repository\OfferJobRepository;
use Symfony\Component\Security\Http\Attribute\IsGranted;
// Imports pour le PDF
use Dompdf\Dompdf;
use Dompdf\Options;

#[Route('/demande/job')]
final class DemandeJobController extends AbstractController
{
    #[Route(name: 'app_demande_job_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(Request $request, DemandeJobRepository $repository): Response
    {
        // Récupération des paramètres de recherche et de tri
        $searchId = $request->query->get('searchId');
        $sort = $request->query->get('sort', 'id'); // Tri par ID par défaut
        $direction = $request->query->get('direction', 'ASC'); // Croissant par défaut

        // Champs de tri autorisés pour éviter les injections
        $allowedSortFields = ['id', 'candidat_id'];
        if (!in_array($sort, $allowedSortFields)) {
            $sort = 'id';
        }

        // Directions autorisées
        $allowedDirections = ['ASC', 'DESC'];
        if (!in_array($direction, $allowedDirections)) {
            $direction = 'ASC';
        }

        // Utilisation du QueryBuilder pour appliquer le tri dans tous les cas
        $qb = $repository->createQueryBuilder('d');

        if ($searchId) {
            $qb->andWhere('d.candidat_id = :searchId')
               ->setParameter('searchId', $searchId);
        }

        $qb->orderBy('d.' . $sort, $direction);

        $demandes = $qb->getQuery()->getResult();

        return $this->render('demande_job/index.html.twig', [
            'demande_jobs' => $demandes,
            'currentSort' => $sort,
            'currentDirection' => $direction
        ]);
    }

    #[Route('/export/pdf', name: 'app_demande_job_export_pdf', methods: ['GET'])]
    public function exportPdf(DemandeJobRepository $repository): Response
    {
        $demandes = $repository->findAll();

        // Configuration de Dompdf
        $pdfOptions = new Options();
        $pdfOptions->set('defaultFont', 'Arial');
        $pdfOptions->set('isRemoteEnabled', true); // Utile pour charger des images/css
        
        $dompdf = new Dompdf($pdfOptions);
        
        // Génération du HTML
        $html = $this->renderView('demande_job/pdf_export.html.twig', [
            'demandes' => $demandes
        ]);
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Retourne le fichier PDF au navigateur
        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="liste_candidatures_art_db.pdf"'
        ]);
    }

    #[Route('/new', name: 'app_demande_job_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger, OfferJobRepository $offerRepository, DemandeJobRepository $demandeJobRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        
        $demandeJob = new DemandeJob();
        // Set the logged-in user's ID as the candidat_id
        $demandeJob->setCandidatId((string)$user->getId());
        
        // If offre_id is provided, set it on the new candidature
        $offreId = $request->query->get('offre_id');
        if ($offreId) {
            $offre = $offerRepository->find($offreId);
            if ($offre) {
                // Check if user has already applied to this job
                $existingApplication = $demandeJobRepository->findOneBy([
                    'candidat_id' => (string)$user->getId(),
                    'offre' => $offre
                ]);
                
                if ($existingApplication) {
                    $this->addFlash('error', 'Vous avez déjà postulé à cette offre d\'emploi.');
                    return $this->redirectToRoute('app_offer_job_show', ['id' => $offreId], Response::HTTP_SEE_OTHER);
                }
                
                $demandeJob->setOffre($offre);
            }
        }
        
        $form = $this->createForm(DemandeJobType::class, $demandeJob);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cv_url')->getData();
            if ($cvFile) {
                try {
                    // Validate PDF extension
                    $extension = strtolower($cvFile->guessExtension());
                    if ($extension !== 'pdf') {
                        $this->addFlash('error', 'Le fichier doit être au format PDF. Extension détectée: .' . $extension);
                        return $this->render('demande_job/new.html.twig', [
                            'demande_job' => $demandeJob,
                            'form' => $form,
                        ]);
                    }

                    $originalFilename = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = $slugger->slug($originalFilename);
                    $uniqueId = bin2hex(random_bytes(8)); // More reliable than uniqid()
                    $newFilename = $safeFilename.'-'.$uniqueId.'.pdf';

                    $cvFile->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/cv',
                        $newFilename
                    );
                    $demandeJob->setCvUrl($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload du CV: ' . $e->getMessage());
                    return $this->render('demande_job/new.html.twig', [
                        'demande_job' => $demandeJob,
                        'form' => $form,
                    ]);
                }
            }

            $entityManager->persist($demandeJob);
            $entityManager->flush();

            $this->addFlash('success', 'Votre candidature a été envoyée avec succès!');
            return $this->redirectToRoute('app_offer_job_show', ['id' => $demandeJob->getOffre()->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('demande_job/new.html.twig', [
            'demande_job' => $demandeJob,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_demande_job_show', methods: ['GET'])]
    public function show(DemandeJob $demandeJob): Response
    {
        $user = $this->getUser();
        $isAdmin = $user && in_array('ROLE_ADMIN', $user->getRoles());
        
        if (!$user || (!$isAdmin && (string)($user->getId() ?? '') !== $demandeJob->getCandidatId())) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette candidature.');
        }
        
        return $this->render('demande_job/show.html.twig', [
            'demande_job' => $demandeJob,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_demande_job_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, DemandeJob $demandeJob, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $user = $this->getUser();
        $isAdmin = $user && in_array('ROLE_ADMIN', $user->getRoles());
        
        if (!$user || (!$isAdmin && (string)($user->getId() ?? '') !== $demandeJob->getCandidatId())) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette candidature.');
        }
        
        $form = $this->createForm(DemandeJobType::class, $demandeJob);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cv_url')->getData();
            if ($cvFile) {
                try {
                    // Validate PDF extension
                    $extension = strtolower($cvFile->guessExtension());
                    if ($extension !== 'pdf') {
                        $this->addFlash('error', 'Le fichier doit être au format PDF. Extension détectée: .' . $extension);
                        return $this->render('demande_job/edit.html.twig', [
                            'demande_job' => $demandeJob,
                            'form' => $form,
                        ]);
                    }

                    $originalFilename = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = $slugger->slug($originalFilename);
                    $uniqueId = bin2hex(random_bytes(8)); // More reliable than uniqid()
                    $newFilename = $safeFilename.'-'.$uniqueId.'.pdf';

                    $cvFile->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/cv',
                        $newFilename
                    );
                    $demandeJob->setCvUrl($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload du CV: ' . $e->getMessage());
                    return $this->render('demande_job/edit.html.twig', [
                        'demande_job' => $demandeJob,
                        'form' => $form,
                    ]);
                }
            }

            $entityManager->flush();
            $this->addFlash('success', 'Votre candidature a été mise à jour avec succès!');
            return $this->redirectToRoute('app_offer_job_show', ['id' => $demandeJob->getOffre()->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('demande_job/edit.html.twig', [
            'demande_job' => $demandeJob,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/download-cv', name: 'app_demande_job_download_cv', methods: ['GET'])]
    public function downloadCv(DemandeJob $demandeJob): Response
    {
        if (!$demandeJob->getCvUrl()) {
            throw new NotFoundHttpException('Aucun CV n\'a été fourni pour cette candidature.');
        }

        $cvPath = $this->getParameter('kernel.project_dir') . '/public/uploads/cv/' . $demandeJob->getCvUrl();
        
        if (!file_exists($cvPath)) {
            throw new NotFoundHttpException('Le fichier CV n\'existe pas.');
        }

        $response = new BinaryFileResponse($cvPath);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            'CV_' . $demandeJob->getCandidatId() . '.pdf'
        );

        return $response;
    }

    #[Route('/{id}', name: 'app_demande_job_delete', methods: ['POST'])]
    public function delete(Request $request, DemandeJob $demandeJob, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$demandeJob->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($demandeJob);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_demande_job_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/accept', name: 'app_demande_job_accept', methods: ['POST'])]
    public function accept(Request $request, DemandeJob $demandeJob, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('accept'.$demandeJob->getId(), $request->getPayload()->getString('_token'))) {
            $demandeJob->setStatus('accepted');
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/decline', name: 'app_demande_job_decline', methods: ['POST'])]
    public function decline(Request $request, DemandeJob $demandeJob, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('decline'.$demandeJob->getId(), $request->getPayload()->getString('_token'))) {
            $demandeJob->setStatus('declined');
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
    }
}