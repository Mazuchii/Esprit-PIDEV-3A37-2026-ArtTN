<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Form\EvenementType;
use App\Repository\EvenementRepository;
use App\Repository\ReservationRepository;
use App\Service\PriceOptimizerService;
use App\Service\RecommendationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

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

        $totalEvenements = count($queryBuilder->getQuery()->getResult());
        $totalPages = ceil($totalEvenements / $limit);
        $offset = ($page - 1) * $limit;

        $queryBuilder->setFirstResult($offset)->setMaxResults($limit);
        $evenements = $queryBuilder->getQuery()->getResult();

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

            $placesDisponibles = max(0, (int)$evenement->getNbPlaces() - (int)$totalReserved);
            
            $evenementsWithPlaces[] = [
                'evenement' => $evenement,
                'places_disponibles' => $placesDisponibles,
                'pourcentage' => $evenement->getNbPlaces() > 0 ? 
                    (($evenement->getNbPlaces() - $placesDisponibles) / (float)$evenement->getNbPlaces()) * 100 : 0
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
     * AJOUT�? : Méthode manquante qui causait l'erreur
     */
    #[Route('/{id}/details', name: 'app_evenement_details', methods: ['GET'])]
    public function details(Evenement $evenement, EntityManagerInterface $em, RecommendationService $recoService): Response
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

        return $this->render('front/evenement/details.html.twig', [
            'evenement' => $evenement,
            'places_disponibles' => max(0, (int)$evenement->getNbPlaces() - (int)$totalReserved),
            'pourcentage_remplissage' => $evenement->getNbPlaces() > 0 ? 
                (($evenement->getNbPlaces() - (max(0, (int)$evenement->getNbPlaces() - (int)$totalReserved))) / (float)$evenement->getNbPlaces()) * 100 : 0,
            'recommendations' => $recoService->getRecommendations($evenement, 3)
        ]);
    }

    /**
     * PARTIE ADMIN - Tableau de bord
     */
    #[Route('/admin/dashboard', name: 'app_evenement_dashboard', methods: ['GET', 'POST'])]
    public function dashboard(
        Request $request,
        EvenementRepository $evenementRepository,
        ReservationRepository $reservationRepository,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        PriceOptimizerService $priceOptimizer
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Create new event form
        $evenement = new Evenement();
        $eventForm = $this->createForm(EvenementType::class, $evenement);
        $eventForm->handleRequest($request);

        if ($eventForm->isSubmitted() && $eventForm->isValid()) {
            $imageFile = $eventForm->get('image')->getData();
            if ($imageFile) {
                $evenement->setImage($this->uploadImage($imageFile, $slugger));
            } else {
                $evenement->setImage('default.jpg');
            }
            // Set lat/lng/address from form data
            $lat = $request->request->get('lat');
            $lng = $request->request->get('lng');
            $adresse = $request->request->get('adresse');
            if ($lat) $evenement->setLat((float)$lat);
            if ($lng) $evenement->setLng((float)$lng);
            if ($adresse) $evenement->setAdresse((string)$adresse);
            
            $user = $this->getUser();
            if ($user instanceof \App\Entity\User) {
                $evenement->setCreatedBy($user);
            }
            $em->persist($evenement);
            $em->flush();
            $this->addFlash('success', '�?vénement créé avec succès!');
            return $this->redirectToRoute('app_evenement_dashboard');
        }

        $evenements = $evenementRepository->findAll();
        $stats = [];
        
        foreach ($evenements as $evt) {
            $totalReserved = $em->createQueryBuilder()
                ->select('SUM(r.nbPlaces)')
                ->from(Reservation::class, 'r')
                ->where('r.evenement = :evenement')
                ->andWhere('r.statut = :statut')
                ->setParameter('evenement', $evt)
                ->setParameter('statut', 'acceptée')
                ->getQuery()
                ->getSingleScalarResult() ?? 0;
                
            $revenue = (int)$totalReserved * (float)$evt->getPrix();
            $capacite = (int)$evt->getNbPlaces();
            $tauxRemplissage = ($capacite > 0) ? ((int)$totalReserved / $capacite) : 0;

            // LOGIQUE DE PR�?DICTION
            $prediction = "Stable";
            $aiClass = "secondary";
            $recommandation = "Maintenir la stratégie actuelle.";

            if ($tauxRemplissage >= 0.9) {
                $prediction = "SOLD OUT IMMINENT";
                $aiClass = "danger";
                $recommandation = "Succès massif ! Envisagez une deuxième date.";
            } elseif ($tauxRemplissage >= 0.5) {
                $prediction = "SUCC�^S PR�?DIT";
                $aiClass = "warning";
                $recommandation = "Forte demande. Boostez la communication.";
            }

            // Get AI price recommendation
            $recommendedPrice = $priceOptimizer->getRecommendedPrice($evt);

            $stats[] = [
                'evenement' => $evt,
                'reservations' => (int)$totalReserved,
                'revenue' => (float)$revenue,
                'places_restantes' => max(0, $capacite - (int)$totalReserved),
                'prediction' => $prediction,
                'ai_class' => $aiClass,
                'recommandation' => $recommandation,
                'revenu_final_estime' => ($tauxRemplissage > 0) ? round($revenue / $tauxRemplissage, 2) : 0,
                'recommended_price' => $recommendedPrice
            ];
        }

        // Get reservation statistics
        $totalReservations = $reservationRepository->count([]);
        $pendingReservations = $reservationRepository->count(['statut' => 'en attente']);
        $acceptedReservations = $reservationRepository->count(['statut' => 'acceptée']);
        $rejectedReservations = $reservationRepository->count(['statut' => 'rejetée']);

        $reservationStats = [
            'total' => $totalReservations,
            'pending' => $pendingReservations,
            'accepted' => $acceptedReservations,
            'rejected' => $rejectedReservations
        ];

        return $this->render('admin/evenement/dashboard.html.twig', [
            'stats' => $stats,
            'total_evenements' => count($evenements),
            'eventForm' => $eventForm,
            'reservationStats' => $reservationStats
        ]);
    }

    /**
     * PARTIE ADMIN - Liste standard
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
     * Modal form for creating a new event - AJAX endpoint
     */
    #[Route('/admin/new/modal', name: 'app_evenement_new_modal', methods: ['GET'])]
    public function newModal(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $evenement = new Evenement();
        $form = $this->createForm(EvenementType::class, $evenement);
        
        return $this->render('admin/evenement/_form_modal.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
            'modal_type' => 'new'
        ]);
    }

    /**
     * Handle form submission for new event via AJAX
     */
    #[Route('/admin/new/submit', name: 'app_evenement_new_submit', methods: ['POST'])]
    public function newSubmit(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Manual validation with custom error messages
        $errors = [];
        
        // Get all request data
        $allData = $request->request->all();
        
        // Debug: Log the received data
        error_log('Received POST data: ' . print_r($allData, true));
        
        // Handle Symfony form structure (with 'evenement' prefix) or flat structure
        $formData = [];
        if (isset($allData['evenement']) && is_array($allData['evenement'])) {
            $formData = $allData['evenement'];
        } else {
            $formData = $allData;
        }
        
        // Debug: Log the form data being used
        error_log('Form data being validated: ' . print_r($formData, true));
        
        // Validate titre
        $titre = isset($formData['titre']) ? trim($formData['titre']) : '';
        if (empty($titre)) {
            $errors['titre'] = ['message' => 'Le titre est obligatoire.', 'field' => 'Titre'];
        } elseif (strlen($titre) < 3) {
            $errors['titre'] = ['message' => 'Le titre doit contenir au moins 3 caractères.', 'field' => 'Titre'];
        } elseif (strlen($titre) > 255) {
            $errors['titre'] = ['message' => 'Le titre ne peut pas dépasser 255 caractères.', 'field' => 'Titre'];
        }
        
        // Validate description
        $description = isset($formData['description']) ? trim($formData['description']) : '';
        if (empty($description)) {
            $errors['description'] = ['message' => 'La description est obligatoire.', 'field' => 'Description'];
        } elseif (strlen($description) < 10) {
            $errors['description'] = ['message' => 'La description doit contenir au moins 10 caractères.', 'field' => 'Description'];
        }
        
        // Validate categorie
        $categorie = isset($formData['categorie']) ? trim($formData['categorie']) : '';
        if (empty($categorie)) {
            $errors['categorie'] = ['message' => 'La catégorie est obligatoire.', 'field' => 'Catégorie'];
        } elseif (strlen($categorie) < 2) {
            $errors['categorie'] = ['message' => 'La catégorie doit contenir au moins 2 caractères.', 'field' => 'Catégorie'];
        }
        
        // Validate lieu
        $lieu = isset($formData['lieu']) ? trim($formData['lieu']) : '';
        if (empty($lieu)) {
            $errors['lieu'] = ['message' => 'Le lieu est obligatoire.', 'field' => 'Lieu'];
        } elseif (strlen($lieu) < 3) {
            $errors['lieu'] = ['message' => 'Le lieu doit contenir au moins 3 caractères.', 'field' => 'Lieu'];
        }
        
        // Validate prix
        $prix = isset($formData['prix']) ? trim($formData['prix']) : '';
        if (empty($prix)) {
            $errors['prix'] = ['message' => 'Le prix est obligatoire.', 'field' => 'Prix'];
        } elseif (!is_numeric($prix)) {
            $errors['prix'] = ['message' => 'Le prix doit être un nombre.', 'field' => 'Prix'];
        } elseif ((float)$prix < 0.01) {
            $errors['prix'] = ['message' => 'Le prix doit être supérieur à 0.', 'field' => 'Prix'];
        } elseif ((float)$prix > 10000) {
            $errors['prix'] = ['message' => 'Le prix ne peut pas dépasser 10000 TND.', 'field' => 'Prix'];
        }
        
        // Validate nbPlaces
        $nbPlaces = isset($formData['nbPlaces']) ? trim($formData['nbPlaces']) : '';
        if (empty($nbPlaces)) {
            $errors['nbPlaces'] = ['message' => 'Le nombre de places est obligatoire.', 'field' => 'Nombre de places'];
        } elseif (!is_numeric($nbPlaces)) {
            $errors['nbPlaces'] = ['message' => 'Le nombre de places doit être un nombre.', 'field' => 'Nombre de places'];
        } elseif ((int)$nbPlaces < 1) {
            $errors['nbPlaces'] = ['message' => 'Le nombre de places doit être au moins 1.', 'field' => 'Nombre de places'];
        } elseif ((int)$nbPlaces > 100000) {
            $errors['nbPlaces'] = ['message' => 'Le nombre de places ne peut pas dépasser 100000.', 'field' => 'Nombre de places'];
        }
        
        // Validate dateEvenement - multiple format attempts
        $dateEvenement = isset($formData['dateEvenement']) ? trim($formData['dateEvenement']) : '';
        if (empty($dateEvenement)) {
            $errors['dateEvenement'] = ['message' => 'La date de l\'événement est obligatoire.', 'field' => 'Date de l\'événement'];
        } else {
            $dateObj = null;
            // Try different formats
            $formats = ['Y-m-d H:i', 'Y-m-d\TH:i', 'Y-m-d', 'd/m/Y H:i', 'd-m-Y H:i'];
            foreach ($formats as $format) {
                $dateObj = \DateTime::createFromFormat($format, $dateEvenement);
                if ($dateObj !== false) {
                    break;
                }
            }
            
            if ($dateObj === false) {
                // Try with timezone
                try {
                    $dateObj = new \DateTime($dateEvenement);
                } catch (\Exception $e) {
                    $dateObj = false;
                }
            }
            
            if ($dateObj === false) {
                $errors['dateEvenement'] = ['message' => 'Format de date invalide. Utilisez le format YYYY-MM-DD HH:MM.', 'field' => 'Date de l\'événement'];
            } elseif ($dateObj <= new \DateTime()) {
                $errors['dateEvenement'] = ['message' => 'La date doit être dans le futur.', 'field' => 'Date de l\'événement'];
            }
        }
        
        // If there are validation errors, return them with better formatting
        if (!empty($errors)) {
            error_log('Validation errors: ' . print_r($errors, true));
            return $this->json([
                'success' => false, 
                'errors' => $errors,
                'debug' => 'Validation failed'
            ], 400);
        }
        
        // If validation passes, create the event
        try {
            $evenement = new Evenement();
            $evenement->setTitre($titre);
            $evenement->setDescription($description);
            $evenement->setCategorie($categorie);
            $evenement->setLieu($lieu);
            $evenement->setPrix((float)$prix);
            $evenement->setNbPlaces((int)$nbPlaces);
            $evenement->setDateEvenement(new \DateTimeImmutable($dateEvenement));
            
            // Set default values for lat/lng/adresse (required fields in DB)
            $lat = $allData['lat'] ?? null;
            $lng = $allData['lng'] ?? null;
            $adresse = $allData['adresse'] ?? '';
            
            $evenement->setLat($lat ? (float)$lat : 0.0);
            $evenement->setLng($lng ? (float)$lng : 0.0);
            $evenement->setAdresse($adresse ?: $lieu); // Use lieu as default address if not provided
            
            // Handle image upload
            $imageFile = null;
            $files = $request->files->all();
            if (isset($files['evenement']) && isset($files['evenement']['image'])) {
                $imageFile = $files['evenement']['image'];
            }
            
            if ($imageFile) {
                $evenement->setImage($this->uploadImage($imageFile, $slugger));
            } else {
                $evenement->setImage('default.jpg');
            }
            
            $motsCles = $formData['motsCles'] ?? null;
            if ($motsCles) {
                $evenement->setMotsCles($motsCles);
            }
            
            $user = $this->getUser();
            if ($user instanceof \App\Entity\User) {
                $evenement->setCreatedBy($user);
            }
            $entityManager->persist($evenement);
            $entityManager->flush();
            
            // Add flash message for dashboard
            $this->addFlash('success', '�?vénement "' . $titre . '" créé avec succès!');
            
            return $this->json(['success' => true, 'message' => '�?vénement créé avec succès']);
        } catch (\Exception $e) {
            error_log('Error saving event: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            return $this->json([
                'success' => false, 
                'errors' => [
                    '_form' => [
                        'message' => 'Erreur serveur: ' . $e->getMessage(), 
                        'field' => 'Formulaire'
                    ]
                ], 
                'debug' => 'Server error'
            ], 400);
        }
    }

    /**
     * Modal form for editing an event - AJAX endpoint
     */
    #[Route('/admin/{id}/edit/modal', name: 'app_evenement_edit_modal', methods: ['GET'])]
    public function editModal(Evenement $evenement): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $form = $this->createForm(EvenementType::class, $evenement);
        
        return $this->render('admin/evenement/_form_modal.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
            'modal_type' => 'edit'
        ]);
    }

    /**
     * Handle form submission for editing an event via AJAX
     */
    #[Route('/admin/{id}/edit/submit', name: 'app_evenement_edit_submit', methods: ['POST'])]
    public function editSubmit(Evenement $evenement, Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Manual validation with custom error messages (same as newSubmit)
        $errors = [];
        $data = $request->request->all();
        
        // Handle both with and without 'evenement' prefix
        $formData = $data['evenement'] ?? $data;
        
        // Validate titre
        $titre = $formData['titre'] ?? '';
        if (empty($titre)) {
            $errors['titre'] = ['message' => 'Le titre est obligatoire.', 'field' => 'Titre'];
        } elseif (strlen($titre) < 3) {
            $errors['titre'] = ['message' => 'Le titre doit contenir au moins 3 caractères.', 'field' => 'Titre'];
        } elseif (strlen($titre) > 255) {
            $errors['titre'] = ['message' => 'Le titre ne peut pas dépasser 255 caractères.', 'field' => 'Titre'];
        }
        
        // Validate description
        $description = $formData['description'] ?? '';
        if (empty($description)) {
            $errors['description'] = ['message' => 'La description est obligatoire.', 'field' => 'Description'];
        } elseif (strlen($description) < 10) {
            $errors['description'] = ['message' => 'La description doit contenir au moins 10 caractères.', 'field' => 'Description'];
        }
        
        // Validate categorie
        $categorie = $formData['categorie'] ?? '';
        if (empty($categorie)) {
            $errors['categorie'] = ['message' => 'La catégorie est obligatoire.', 'field' => 'Catégorie'];
        } elseif (strlen($categorie) < 2) {
            $errors['categorie'] = ['message' => 'La catégorie doit contenir au moins 2 caractères.', 'field' => 'Catégorie'];
        }
        
        // Validate lieu
        $lieu = $formData['lieu'] ?? '';
        if (empty($lieu)) {
            $errors['lieu'] = ['message' => 'Le lieu est obligatoire.', 'field' => 'Lieu'];
        } elseif (strlen($lieu) < 3) {
            $errors['lieu'] = ['message' => 'Le lieu doit contenir au moins 3 caractères.', 'field' => 'Lieu'];
        }
        
        // Validate prix
        $prix = $formData['prix'] ?? '';
        if (empty($prix)) {
            $errors['prix'] = ['message' => 'Le prix est obligatoire.', 'field' => 'Prix'];
        } elseif (!is_numeric($prix)) {
            $errors['prix'] = ['message' => 'Le prix doit être un nombre.', 'field' => 'Prix'];
        } elseif ($prix < 0.01) {
            $errors['prix'] = ['message' => 'Le prix doit être supérieur à 0.', 'field' => 'Prix'];
        } elseif ($prix > 10000) {
            $errors['prix'] = ['message' => 'Le prix ne peut pas dépasser 10000 TND.', 'field' => 'Prix'];
        }
        
        // Validate nbPlaces
        $nbPlaces = $formData['nbPlaces'] ?? '';
        if (empty($nbPlaces)) {
            $errors['nbPlaces'] = ['message' => 'Le nombre de places est obligatoire.', 'field' => 'Nombre de places'];
        } elseif (!is_numeric($nbPlaces)) {
            $errors['nbPlaces'] = ['message' => 'Le nombre de places doit être un nombre.', 'field' => 'Nombre de places'];
        } elseif ($nbPlaces < 1) {
            $errors['nbPlaces'] = ['message' => 'Le nombre de places doit être au moins 1.', 'field' => 'Nombre de places'];
        } elseif ($nbPlaces > 100000) {
            $errors['nbPlaces'] = ['message' => 'Le nombre de places ne peut pas dépasser 100000.', 'field' => 'Nombre de places'];
        }
        
        // Validate dateEvenement
        $dateEvenement = $formData['dateEvenement'] ?? '';
        if (empty($dateEvenement)) {
            $errors['dateEvenement'] = ['message' => 'La date de l\'événement est obligatoire.', 'field' => 'Date de l\'événement'];
        } else {
            $dateObj = \DateTime::createFromFormat('Y-m-d H:i', $dateEvenement);
            if (!$dateObj) {
                try {
                    $dateObj = new \DateTime($dateEvenement);
                } catch (\Exception $e) {
                    $dateObj = false;
                }
            }
            if ($dateObj === false) {
                $errors['dateEvenement'] = ['message' => 'Format de date invalide. Utilisez YYYY-MM-DD HH:MM.', 'field' => 'Date de l\'événement'];
            } elseif ($dateObj <= new \DateTime()) {
                $errors['dateEvenement'] = ['message' => 'La date doit être dans le futur.', 'field' => 'Date de l\'événement'];
            }
        }
        
        // If there are validation errors, return them
        if (!empty($errors)) {
            return $this->json(['success' => false, 'errors' => $errors], 400);
        }
        
        // If validation passes, update the event
        try {
            $evenement->setTitre($titre);
            $evenement->setDescription($description);
            $evenement->setCategorie($categorie);
            $evenement->setLieu($lieu);
            $evenement->setPrix((float)$prix);
            $evenement->setNbPlaces((int)$nbPlaces);
            $evenement->setDateEvenement(new \DateTimeImmutable($dateEvenement));
            
            // Set/update values for lat/lng/adresse
            $lat = $data['lat'] ?? null;
            $lng = $data['lng'] ?? null;
            $adresse = $data['adresse'] ?? '';
            $evenement->setLat($lat ? (float)$lat : 0.0);
            $evenement->setLng($lng ? (float)$lng : 0.0);
            $evenement->setAdresse($adresse ?: $lieu);
            
            // Handle image
            $oldImage = $evenement->getImage();
            $imageFile = $request->files->get('evenement')['image'] ?? null;
            if ($imageFile) {
                $evenement->setImage($this->uploadImage($imageFile, $slugger));
                if ($oldImage && $oldImage !== 'default.jpg') {
                    $this->deleteOldImage($oldImage);
                }
            }
            
            // Handle optional fields
            $motsCles = $formData['motsCles'] ?? null;
            if ($motsCles !== null) {
                $evenement->setMotsCles($motsCles);
            }
            
            $entityManager->flush();
            
            // Add flash message for dashboard
            $this->addFlash('success', '�?vénement "' . $titre . '" modifié avec succès!');
            
            return $this->json(['success' => true, 'message' => '�?vénement modifié avec succès']);
        } catch (\Exception $e) {
            error_log('Error updating event: ' . $e->getMessage());
            return $this->json(['success' => false, 'errors' => ['_form' => ['message' => 'Erreur serveur: ' . $e->getMessage(), 'field' => 'Formulaire']]], 400);
        }
    }

    #[Route('/admin/new', name: 'app_evenement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $evenement = new Evenement();
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();
            if ($imageFile) {
                $evenement->setImage($this->uploadImage($imageFile, $slugger));
            } else {
                $evenement->setImage('default.jpg');
            }
            $entityManager->persist($evenement);
            $entityManager->flush();
            return $this->redirectToRoute('app_evenement_index');
        }
        return $this->render('admin/evenement/new.html.twig', ['evenement' => $evenement, 'form' => $form]);
    }

    #[Route('/admin/{id}/edit', name: 'app_evenement_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Evenement $evenement, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $oldImage = $evenement->getImage();
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();
            if ($imageFile) {
                $evenement->setImage($this->uploadImage($imageFile, $slugger));
                if ($oldImage && $oldImage !== 'default.jpg') $this->deleteOldImage($oldImage);
            }
            $entityManager->flush();
            return $this->redirectToRoute('app_evenement_index');
        }
        return $this->render('admin/evenement/edit.html.twig', ['evenement' => $evenement, 'form' => $form]);
    }

    #[Route('/admin/{id}/delete', name: 'app_evenement_delete', methods: ['POST'])]
    public function delete(Request $request, Evenement $evenement, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        if ($this->isCsrfTokenValid('delete'.$evenement->getId(), (string)$request->request->get('_token'))) {
            if ($evenement->getImage() && $evenement->getImage() !== 'default.jpg') $this->deleteOldImage($evenement->getImage());
            $entityManager->remove($evenement);
            $entityManager->flush();
        }
        return $this->redirectToRoute('app_evenement_index');
    }

    /**
     * Delete event via AJAX - returns JSON
     */
    #[Route('/admin/{id}/delete/ajax', name: 'app_evenement_delete_ajax', methods: ['POST'])]
    public function deleteAjax(Request $request, Evenement $evenement, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        if ($this->isCsrfTokenValid('delete'.$evenement->getId(), (string)$request->request->get('_token'))) {
            if ($evenement->getImage() && $evenement->getImage() !== 'default.jpg') {
                $this->deleteOldImage($evenement->getImage());
            }
            $entityManager->remove($evenement);
            $entityManager->flush();
            
            // Add flash message for dashboard
            $this->addFlash('success', '�?vénement supprimé avec succès!');
            
            return $this->json([
                'success' => true,
                'message' => '�?vénement supprimé avec succès'
            ]);
        }
        
        return $this->json([
            'success' => false,
            'message' => 'Erreur lors de la suppression'
        ], 400);
    }

    private function uploadImage(UploadedFile $imageFile, SluggerInterface $slugger): string
    {
        $safeFilename = $slugger->slug(pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME));
        $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
        $projectDir = $this->getParameter('kernel.project_dir');
        $safeProjectDir = is_string($projectDir) ? $projectDir : '';
        $destination = $safeProjectDir.'/public/uploads/evenements';
        if (!file_exists($destination)) mkdir($destination, 0777, true);
        $imageFile->move($destination, $newFilename);
        return $newFilename;
    }

    private function deleteOldImage(string $filename): void
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $safeProjectDir = is_string($projectDir) ? $projectDir : '';
        $filePath = $safeProjectDir.'/public/uploads/evenements/'.$filename;
        if (file_exists($filePath) && is_file($filePath)) unlink($filePath);
    }
}
