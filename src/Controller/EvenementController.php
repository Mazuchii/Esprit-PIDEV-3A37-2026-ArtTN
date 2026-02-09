<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Form\EvenementType;
use App\Repository\EvenementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[Route('/evenement')]
class EvenementController extends AbstractController
{
    /**
     * PARTIE FRONT-OFFICE - Catalogue des événements
     */
    #[Route('/catalogue', name: 'app_evenement_front', methods: ['GET'])]
    public function catalogue(Request $request, EvenementRepository $repo, EntityManagerInterface $em): Response
    {
        $searchTerm = $request->query->get('search', '');
        $categoryFilter = $request->query->get('category', 'all');
        $page = $request->query->getInt('page', 1);
        $limit = 6;

        // Construire la requête
        $queryBuilder = $repo->createQueryBuilder('e');

        if (!empty($searchTerm)) {
            $queryBuilder->andWhere('e.titre LIKE :search OR e.description LIKE :search OR e.lieu LIKE :search')
                ->setParameter('search', '%' . $searchTerm . '%');
        }

        if ($categoryFilter !== 'all') {
            $queryBuilder->andWhere('e.categorie = :category')
                ->setParameter('category', $categoryFilter);
        }

        $queryBuilder->orderBy('e.date_evenement', 'ASC');

        // Pagination
        $totalEvenements = count($queryBuilder->getQuery()->getResult());
        $totalPages = ceil($totalEvenements / $limit);
        $offset = ($page - 1) * $limit;

        $queryBuilder->setFirstResult($offset)
                     ->setMaxResults($limit);

        $evenements = $queryBuilder->getQuery()->getResult();

        // Calculer les places restantes pour chaque événement
        $evenementsWithPlaces = [];
        foreach ($evenements as $evenement) {
            $totalReserved = $em->createQueryBuilder()
                ->select('SUM(r.nbPlaces)')
                ->from(Reservation::class, 'r')
                ->where('r.evenement = :evenement')
                ->andWhere('r.statut = :statut')
                ->setParameter('evenement', $evenement)
                ->setParameter('statut', 'acceptée')
                ->getQuery()
                ->getSingleScalarResult() ?? 0;

            $placesDisponibles = max(0, $evenement->getNbPlaces() - $totalReserved);
            
            $evenementsWithPlaces[] = [
                'evenement' => $evenement,
                'places_disponibles' => $placesDisponibles,
                'pourcentage' => $evenement->getNbPlaces() > 0 ? 
                    (($evenement->getNbPlaces() - $placesDisponibles) / $evenement->getNbPlaces()) * 100 : 0
            ];
        }

        return $this->render('front/evenement/catalogue.html.twig', [
            'evenements' => $evenementsWithPlaces,
            'searchTerm' => $searchTerm,
            'currentCategory' => $categoryFilter,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'categories' => $repo->findAllCategories()
        ]);
    }

    /**
     * PARTIE FRONT-OFFICE - Détails d'un événement
     */
    #[Route('/{id}/details', name: 'app_evenement_details', methods: ['GET'])]
    public function details(Evenement $evenement, EntityManagerInterface $em): Response
    {
        $totalReserved = $em->createQueryBuilder()
            ->select('SUM(r.nbPlaces)')
            ->from(Reservation::class, 'r')
            ->where('r.evenement = :evenement')
            ->andWhere('r.statut = :statut')
            ->setParameter('evenement', $evenement)
            ->setParameter('statut', 'acceptée')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $placesDisponibles = max(0, $evenement->getNbPlaces() - $totalReserved);

        return $this->render('front/evenement/details.html.twig', [
            'evenement' => $evenement,
            'places_disponibles' => $placesDisponibles,
            'pourcentage_remplissage' => $evenement->getNbPlaces() > 0 ? 
                (($evenement->getNbPlaces() - $placesDisponibles) / $evenement->getNbPlaces()) * 100 : 0
        ]);
    }

    /**
     * PARTIE ADMIN - Liste des événements
     */
    #[Route('/admin/list', name: 'app_evenement_index', methods: ['GET'])]
    public function index(EvenementRepository $evenementRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/evenement/index.html.twig', [
            'evenements' => $evenementRepository->findAll(),
        ]);
    }

    /**
     * PARTIE ADMIN - Créer un nouvel événement
     */
    #[Route('/admin/new', name: 'app_evenement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $evenement = new Evenement();
        $evenement->setCreatedBy($this->getUser());
        
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = $this->uploadImage($imageFile, $slugger);
                $evenement->setImage($newFilename);
            } else {
                $evenement->setImage('default.jpg');
            }

            $entityManager->persist($evenement);
            $entityManager->flush();

            $this->addFlash('success', 'Événement créé avec succès !');
            
            return $this->redirectToRoute('app_evenement_index');
        }

        return $this->render('admin/evenement/new.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
        ]);
    }

    /**
     * PARTIE ADMIN - Modifier un événement
     */
    #[Route('/admin/{id}/edit', name: 'app_evenement_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Evenement $evenement, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $oldImage = $evenement->getImage();
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = $this->uploadImage($imageFile, $slugger);
                $evenement->setImage($newFilename);
                
                // Supprimer l'ancienne image si ce n'est pas l'image par défaut
                if ($oldImage && $oldImage !== 'default.jpg') {
                    $this->deleteOldImage($oldImage);
                }
            } else {
                $evenement->setImage($oldImage);
            }

            $entityManager->flush();
            $this->addFlash('success', 'Événement modifié avec succès !');
            
            return $this->redirectToRoute('app_evenement_index');
        }

        return $this->render('admin/evenement/edit.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
        ]);
    }

    /**
     * PARTIE ADMIN - Supprimer un événement
     */
    #[Route('/admin/{id}/delete', name: 'app_evenement_delete', methods: ['POST'])]
    public function delete(Request $request, Evenement $evenement, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('delete'.$evenement->getId(), $request->request->get('_token'))) {
            // Supprimer l'image associée si ce n'est pas l'image par défaut
            if ($evenement->getImage() && $evenement->getImage() !== 'default.jpg') {
                $this->deleteOldImage($evenement->getImage());
            }
            
            $entityManager->remove($evenement);
            $entityManager->flush();
            
            $this->addFlash('success', 'Événement supprimé avec succès !');
        } else {
            $this->addFlash('error', 'Token CSRF invalide.');
        }

        return $this->redirectToRoute('app_evenement_index');
    }

    /**
     * PARTIE ADMIN - Tableau de bord (optionnel)
     */
    #[Route('/admin/dashboard', name: 'app_evenement_dashboard', methods: ['GET'])]
    public function dashboard(EvenementRepository $evenementRepository, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $evenements = $evenementRepository->findAll();
        $stats = [];
        
        foreach ($evenements as $evenement) {
            $totalReserved = $em->createQueryBuilder()
                ->select('SUM(r.nbPlaces)')
                ->from(Reservation::class, 'r')
                ->where('r.evenement = :evenement')
                ->andWhere('r.statut = :statut')
                ->setParameter('evenement', $evenement)
                ->setParameter('statut', 'acceptée')
                ->getQuery()
                ->getSingleScalarResult() ?? 0;
                
            $revenue = $totalReserved * $evenement->getPrix();
            
            $stats[] = [
                'evenement' => $evenement,
                'reservations' => $totalReserved,
                'revenue' => $revenue,
                'places_restantes' => max(0, $evenement->getNbPlaces() - $totalReserved)
            ];
        }

        return $this->render('admin/evenement/dashboard.html.twig', [
            'stats' => $stats,
            'total_evenements' => count($evenements)
        ]);
    }

    /**
     * Méthode privée : Upload d'image
     */
    private function uploadImage(UploadedFile $imageFile, SluggerInterface $slugger): string
    {
        $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

        $destination = $this->getParameter('kernel.project_dir').'/public/uploads/evenements';

        // Créer le dossier s'il n'existe pas
        if (!file_exists($destination)) {
            mkdir($destination, 0777, true);
        }

        try {
            $imageFile->move($destination, $newFilename);
        } catch (FileException $e) {
            throw new \RuntimeException('Erreur lors de l\'upload de l\'image : ' . $e->getMessage());
        }

        return $newFilename;
    }

    /**
     * Méthode privée : Supprimer une ancienne image
     */
    private function deleteOldImage(string $filename): void
    {
        $filePath = $this->getParameter('kernel.project_dir').'/public/uploads/evenements/'.$filename;
        
        if (file_exists($filePath) && is_file($filePath)) {
            unlink($filePath);
        }
    }
    
    /**
     * API - Recherche d'événements (pour autocomplétion)
     */
    #[Route('/api/search', name: 'app_evenement_api_search', methods: ['GET'])]
    public function apiSearch(Request $request, EvenementRepository $repo): Response
    {
        $query = $request->query->get('q', '');
        $limit = $request->query->getInt('limit', 10);
        
        if (empty($query)) {
            return $this->json([]);
        }
        
        $evenements = $repo->createQueryBuilder('e')
            ->where('e.titre LIKE :query')
            ->orWhere('e.description LIKE :query')
            ->orWhere('e.lieu LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
            
        $results = [];
        foreach ($evenements as $evenement) {
            $results[] = [
                'id' => $evenement->getId(),
                'titre' => $evenement->getTitre(),
                'date' => $evenement->getDateEvenement()->format('d/m/Y H:i'),
                'lieu' => $evenement->getLieu(),
                'prix' => $evenement->getPrix(),
                'url' => $this->generateUrl('app_evenement_details', ['id' => $evenement->getId()])
            ];
        }
        
        return $this->json($results);
    }
}