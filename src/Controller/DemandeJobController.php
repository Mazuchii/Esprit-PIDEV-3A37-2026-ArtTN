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
use App\Service\AIModelService;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
// Imports pour le PDF
use Dompdf\Dompdf;
use Dompdf\Options;

#[Route('/demande/job')]
final class DemandeJobController extends AbstractController
{
    private const MAX_CV_SIZE_BYTES = 5242880;

    public function __construct(
        private AIModelService $aiModelService
    ) {}

    #[Route(name: 'app_demande_job_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(Request $request, DemandeJobRepository $repository): Response
    {
        // Recuperation des parametres de recherche et de tri
        $searchId = $request->query->get('searchId');
        $sort = $request->query->get('sort', 'id'); // Tri par ID par defaut
        $direction = $request->query->get('direction', 'ASC'); // Croissant par defaut

        // Champs de tri autorises pour eviter les injections
        $allowedSortFields = ['id', 'candidat_id'];
        if (!in_array($sort, $allowedSortFields)) {
            $sort = 'id';
        }

        // Directions autorisees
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
        
        // Generation du HTML
        $html = $this->renderView('demande_job/pdf_export.html.twig', [
            'demandes' => $demandes
        ]);
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Retourne le fichier PDF au navigateur
        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="liste_candidatures_esprit_museum.pdf"'
        ]);
    }

    #[Route('/export/csv', name: 'app_demande_job_export_csv', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function exportCsv(DemandeJobRepository $repository): Response
    {
        $rows = ["ID;Candidat;Offre;Statut;Score IA;CV\n"];

        foreach ($repository->findAll() as $demande) {
            $rows[] = sprintf(
                "%s;%s;%s;%s;%s;%s\n",
                $demande->getId(),
                str_replace(';', ',', (string) $demande->getCandidatId()),
                str_replace(';', ',', (string) ($demande->getOffre()?->getTitre() ?? 'Sans offre')),
                str_replace(';', ',', (string) ($demande->getStatus() ?? 'pending')),
                $demande->getMatchingScore() ?? '',
                $demande->getCvUrl() ? 'CV disponible' : 'Aucun CV'
            );
        }

        return new Response("\xEF\xBB\xBF" . implode('', $rows), Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="candidatures.csv"',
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
        $isFrontApply = $offreId && !$this->isGranted('ROLE_ADMIN');
        $frontOffers = $isFrontApply ? $offerRepository->findBy([], ['id' => 'DESC']) : [];
        if ($offreId) {
            $offre = $offerRepository->find($offreId);
            if ($offre) {
                // Check if user has already applied to this job
                $existingApplication = $demandeJobRepository->findOneBy([
                    'candidat_id' => (string)$user->getId(),
                    'offre' => $offre
                ]);
                
                if ($existingApplication) {
                    $this->addFlash('error', 'Vous avez deja postule a cette offre d\'emploi.');
                    return $this->redirectToRoute('app_offer_job_index', [], Response::HTTP_SEE_OTHER);
                }
                
                $demandeJob->setOffre($offre);
            }
        }
        
        $form = $this->createForm(DemandeJobType::class, $demandeJob);
        $existingCvUrl = trim((string) $demandeJob->getCvUrl());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cv_url')->getData();
            if ($cvFile) {
                try {
                    // Validate PDF extension
                    $extension = strtolower($cvFile->guessExtension());
                    if ($extension !== 'pdf') {
                        $this->addFlash('error', 'Le fichier doit etre au format PDF. Extension detectee: .' . $extension);
                        return $this->render('demande_job/new.html.twig', [
                            'demande_job' => $demandeJob,
                            'form' => $form,
                            'is_front_apply' => $isFrontApply,
                            'front_offers' => $frontOffers,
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
                        'is_front_apply' => $isFrontApply,
                        'front_offers' => $frontOffers,
                    ]);
                }
            }

            $entityManager->persist($demandeJob);
            $entityManager->flush();
            if ($demandeJob->getCvUrl()) {
                $analysis = $this->aiModelService->analyzeAndStore($demandeJob);
                if (!($analysis['success'] ?? false)) {
                    $this->addFlash('error', 'Score IA non calcule: ' . (string) ($analysis['error'] ?? 'Erreur inconnue.'));
                } elseif (($analysis['auto_declined'] ?? false) === true) {
                    $this->addFlash(
                        'error',
                        'Candidature refusee automatiquement (score IA: '
                        . (string) ($analysis['score'] ?? 0)
                        . '/100, seuil min: '
                        . (string) ($analysis['minimum_score'] ?? 0)
                        . ').'
                    );
                }
            }

            $this->addFlash('success', 'Votre candidature a ete envoyee avec succes!');
            if ($request->request->getBoolean('return_dashboard')) {
                return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
            }

            return $this->redirectToRoute('app_user_candidatures', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('demande_job/new.html.twig', [
            'demande_job' => $demandeJob,
            'form' => $form,
            'is_front_apply' => $isFrontApply,
            'front_offers' => $frontOffers,
        ]);
    }

    #[Route('/{id}', name: 'app_demande_job_show', methods: ['GET'])]
    public function show(DemandeJob $demandeJob): Response
    {
        $user = $this->getUser();
        $isAdmin = $user && in_array('ROLE_ADMIN', $user->getRoles());
        
        if (!$user || (!$isAdmin && (string)($user->getId() ?? '') !== $demandeJob->getCandidatId())) {
            throw $this->createAccessDeniedException('Vous n\'avez pas acces a cette candidature.');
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
            throw $this->createAccessDeniedException('Vous n\'avez pas acces a cette candidature.');
        }

        $form = $this->createForm(DemandeJobType::class, $demandeJob);
        $existingCvUrl = trim((string) $demandeJob->getCvUrl());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cv_url')->getData();

            if ($cvFile) {
                try {
                    if (!$cvFile->isValid()) {
                        $this->addFlash('error', 'Le fichier CV est invalide.');
                        return $this->render('demande_job/edit.html.twig', [
                            'demande_job' => $demandeJob,
                            'form' => $form,
                        ]);
                    }

                    $size = (int) $cvFile->getSize();
                    if ($size <= 0 || $size > self::MAX_CV_SIZE_BYTES) {
                        $this->addFlash('error', 'La taille du CV doit etre inferieure ou egale a 5 MB.');
                        return $this->render('demande_job/edit.html.twig', [
                            'demande_job' => $demandeJob,
                            'form' => $form,
                        ]);
                    }

                    $mimeType = (string) $cvFile->getMimeType();
                    if (!in_array($mimeType, ['application/pdf', 'application/x-pdf'], true)) {
                        $this->addFlash('error', 'Le CV doit etre un fichier PDF.');
                        return $this->render('demande_job/edit.html.twig', [
                            'demande_job' => $demandeJob,
                            'form' => $form,
                        ]);
                    }

                    $extension = strtolower((string) ($cvFile->guessExtension() ?: $cvFile->getClientOriginalExtension()));
                    if ($extension !== 'pdf') {
                        $this->addFlash('error', 'Le fichier doit etre au format PDF. Extension detectee: .' . $extension);
                        return $this->render('demande_job/edit.html.twig', [
                            'demande_job' => $demandeJob,
                            'form' => $form,
                        ]);
                    }

                    $originalFilename = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = $slugger->slug($originalFilename);
                    $uniqueId = bin2hex(random_bytes(8));
                    $newFilename = $safeFilename . '-' . $uniqueId . '.pdf';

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

            $lettre = trim((string) $demandeJob->getLettreMotivation());
            $cv = trim((string) $demandeJob->getCvUrl());
            $hasCv = $cv !== '' || $existingCvUrl !== '';

            if ($demandeJob->getOffre() === null || $lettre === '' || !$hasCv) {
                if ($demandeJob->getOffre() === null) {
                    $this->addFlash('error', 'Le poste vise est obligatoire.');
                }
                if ($lettre === '') {
                    $this->addFlash('error', 'La lettre de motivation est obligatoire.');
                }
                if (!$hasCv) {
                    $this->addFlash('error', 'Le CV (PDF) est obligatoire.');
                }

                return $this->render('demande_job/edit.html.twig', [
                    'demande_job' => $demandeJob,
                    'form' => $form,
                ]);
            }

            $entityManager->flush();
            if ($demandeJob->getCvUrl()) {
                $analysis = $this->aiModelService->analyzeAndStore($demandeJob);
                if (!($analysis['success'] ?? false)) {
                    $this->addFlash('error', 'Score IA non calcule: ' . (string) ($analysis['error'] ?? 'Erreur inconnue.'));
                } elseif (($analysis['auto_declined'] ?? false) === true) {
                    $this->addFlash(
                        'error',
                        'Candidature refusee automatiquement (score IA: '
                        . (string) ($analysis['score'] ?? 0)
                        . '/100, seuil min: '
                        . (string) ($analysis['minimum_score'] ?? 0)
                        . ').'
                    );
                }
            }
            $this->addFlash('success', 'Votre candidature a ete mise a jour avec succes!');
            if ($request->request->getBoolean('return_dashboard')) {
                return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
            }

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
            throw new NotFoundHttpException('Aucun CV n\'a ete fourni pour cette candidature.');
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

        return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/accept', name: 'app_demande_job_accept', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function accept(Request $request, DemandeJob $demandeJob, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('accept'.$demandeJob->getId(), $request->getPayload()->getString('_token'))) {
            $demandeJob->setStatus('accepted');
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/decline', name: 'app_demande_job_decline', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function decline(Request $request, DemandeJob $demandeJob, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('decline'.$demandeJob->getId(), $request->getPayload()->getString('_token'))) {
            $demandeJob->setStatus('declined');
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/refresh-score', name: 'app_demande_job_refresh_score', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function refreshScore(Request $request, DemandeJob $demandeJob): Response
    {
        if (!$this->isCsrfTokenValid('refresh_score'.$demandeJob->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide pour le recalcul IA.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
        }

        $analysis = $this->aiModelService->analyzeAndStore($demandeJob);
        if (!($analysis['success'] ?? false)) {
            $this->addFlash('error', 'Echec du recalcul IA: ' . (string) ($analysis['error'] ?? 'Erreur inconnue.'));
            return $this->redirectToRoute('app_dashboard', ['section' => 'candidatures'], Response::HTTP_SEE_OTHER);
        } elseif (($analysis['auto_declined'] ?? false) === true) {
            $this->addFlash(
                'error',
                'Candidature refusee automatiquement (score IA: '
                . (string) ($analysis['score'] ?? 0)
                . '/100, seuil min: '
                . (string) ($analysis['minimum_score'] ?? 0)
                . ').'
            );
        } else {
            $this->addFlash('success', 'Score IA mis a jour: ' . (string) ($analysis['score'] ?? 0) . '/100.');
        }

        return $this->render('demande_job/score_report.html.twig', [
            'demande_job' => $demandeJob,
            'analysis' => $analysis,
        ]);
    }

}
