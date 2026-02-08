<?php

namespace App\Controller;

use App\Entity\DemandeJob;
use App\Form\DemandeJobType;
use App\Repository\DemandeJobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
// Imports pour le PDF
use Dompdf\Dompdf;
use Dompdf\Options;

#[Route('/demande/job')]
final class DemandeJobController extends AbstractController
{
    #[Route(name: 'app_demande_job_index', methods: ['GET'])]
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
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $demandeJob = new DemandeJob();
        $form = $this->createForm(DemandeJobType::class, $demandeJob);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cv_url')->getData();
            if ($cvFile) {
                $originalFilename = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$cvFile->guessExtension();

                try {
                    $cvFile->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/cv',
                        $newFilename
                    );
                    $demandeJob->setCvUrl($newFilename);
                } catch (FileException $e) {}
            }

            $entityManager->persist($demandeJob);
            $entityManager->flush();

            return $this->redirectToRoute('app_demande_job_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('demande_job/new.html.twig', [
            'demande_job' => $demandeJob,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_demande_job_show', methods: ['GET'])]
    public function show(DemandeJob $demandeJob): Response
    {
        return $this->render('demande_job/show.html.twig', [
            'demande_job' => $demandeJob,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_demande_job_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, DemandeJob $demandeJob, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(DemandeJobType::class, $demandeJob);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cv_url')->getData();
            if ($cvFile) {
                $originalFilename = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$cvFile->guessExtension();

                try {
                    $cvFile->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/cv',
                        $newFilename
                    );
                    $demandeJob->setCvUrl($newFilename);
                } catch (FileException $e) {}
            }

            $entityManager->flush();
            return $this->redirectToRoute('app_demande_job_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('demande_job/edit.html.twig', [
            'demande_job' => $demandeJob,
            'form' => $form,
        ]);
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
}