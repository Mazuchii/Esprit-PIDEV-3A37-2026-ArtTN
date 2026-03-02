<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Siege;
use App\Entity\User;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use App\Repository\EvenementRepository;
use App\Repository\UserRepository;
use App\Repository\ProduitRepository;
use App\Repository\ForumPostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

// PDF & QR Code
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Writer\SvgWriter;

class ReservationController extends AbstractController
{
    // ==========================================
    // SECTION FRONT-OFFICE (CLIENT)
    // ==========================================

    #[Route('/reservation/evenement/{id}', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function reserver(Evenement $evenement, Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user) return $this->redirectToRoute('app_login');
        
        /** @var User $user */

        // Initialisation des sièges si l'événement n'en a pas encore
        $sieges = $em->getRepository(Siege::class)->findBy(['evenement' => $evenement]);
        if (count($sieges) === 0) {
            $rangees = ['A', 'B', 'C', 'D', 'E'];
            foreach ($rangees as $lettre) {
                for ($i = 1; $i <= 10; $i++) {
                    // Generate unique reference including event ID to avoid conflicts with other events
                    $siege = (new Siege())->setReference('E' . $evenement->getId() . $lettre . $i)
                                          ->setIsVIP($lettre === 'A')
                                          ->setIsOccupied(false)
                                          ->setEvenement($evenement);
                    $em->persist($siege);
                }
            }
            $em->flush();
            $sieges = $em->getRepository(Siege::class)->findBy(['evenement' => $evenement]);
        }

        $reservation = (new Reservation())
            ->setEvenement($evenement)
            ->setUser($user)
            ->setDateReservation(new \DateTimeImmutable())
            ->setStatut('en attente')
            ->setName($user->getNom())
            ->setSurname($user->getPrenom())
            ->setMail($user->getEmail())
            ->setTel($user->getTelephone());

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedIdsRaw = $request->request->get('selected_sieges_ids');
            if (empty($selectedIdsRaw)) {
                $this->addFlash('error', 'Veuillez sélectionner au moins un siège.');
                return $this->redirectToRoute('app_reservation_new', ['id' => $evenement->getId()]);
            }

            $selectedIds = explode(',', (string)$selectedIdsRaw);
            $nbPlaces = 0; 
            $prixTotal = 0;

            foreach ($selectedIds as $id) {
                $siege = $em->getRepository(Siege::class)->find($id);
                if ($siege && !$siege->isOccupied()) {
                    $siege->setIsOccupied(true)->setReservation($reservation);
                    $nbPlaces++;
                    $prixTotal += $evenement->getPrix() + ($siege->isVIP() ? 10 : 0);
                }
            }
            $reservation->setNbPlaces($nbPlaces)->setPrixTotal($prixTotal);
            $em->persist($reservation);
            $em->flush();
            
            $this->addFlash('success', 'Votre réservation a été créée ! Elle est en attente de validation.');
            return $this->redirectToRoute('app_mes_reservations');
        }

        return $this->render('front/evenement/reservation.html.twig', [
            'form' => $form->createView(),
            'evenement' => $evenement,
            'sieges' => $sieges
        ]);
    }

    #[Route('/mes-reservations', name: 'app_mes_reservations')]
    public function mesReservations(ReservationRepository $repo): Response
    {
        $user = $this->getUser();
        if (!$user) return $this->redirectToRoute('app_login');
        return $this->render('front/evenement/mes_reservations.html.twig', [
            'reservations' => $repo->findBy(['user' => $user], ['dateReservation' => 'DESC']),
        ]);
    }

    #[Route('/reservation/pdf/{id}', name: 'app_reservation_pdf')]
    public function generatePdf(Reservation $reservation): Response
    {
        $user = $this->getUser();
        
        // Allow if: user is owner OR user is admin
        $isOwner = $reservation->getUser() === $user;
        $isAdmin = $user && $this->isGranted('ROLE_ADMIN');
        
        if (!$isOwner && !$isAdmin) {
            throw $this->createAccessDeniedException();
        }
        
        // Only allow PDF for accepted reservations, unless admin
        if ($reservation->getStatut() !== 'acceptée' && !$isAdmin) {
            throw $this->createAccessDeniedException('La réservation doit être acceptée pour générer le billet.');
        }

        // Build seat details for QR code
        $sieges = $reservation->getSiegesSelectionnes();
        $details = [];
        foreach ($sieges as $s) {
            $details[] = $s->getReference() . ($s->isVIP() ? " (VIP)" : " (Standard)");
        }
        
        // Generate QR code with reservation details - more compact format for better scanning
        $qrText = "ART.TN #" . $reservation->getId() . " | " . $reservation->getFullName() . " | " . $reservation->getEvenement()?->getTitre() . " | " . $reservation->getEvenement()?->getDateEvenement()?->format('d/m/Y H:i') . " | " . implode(', ', $details) . " | " . $reservation->getPrixTotal() . " TND";
        $qrCode = new QrCode($qrText);
        $qrCode->setSize(300);
        $qrCode->setMargin(10);
        $qrCodeBase = 'data:image/svg+xml;base64,' . base64_encode((new SvgWriter())->write($qrCode)->getString());

        // Generate PDF using Dompdf
        $dompdf = new Dompdf(new Options([
            'isRemoteEnabled' => true,
            'defaultFont' => 'Helvetica'
        ]));
        $dompdf->loadHtml($this->renderView('front/evenement/billet_pdf.html.twig', [
            'res' => $reservation, 
            'qrCode' => $qrCodeBase
        ]));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Billet_ArtTN_'.$reservation->getId().'.pdf"'
        ]);
    }

    // ==========================================
    // SECTION BACK-OFFICE (ADMIN)
    // ==========================================

    #[Route('/admin/reservations', name: 'app_admin_reservation_index')]
    public function adminReservationIndex(ReservationRepository $repo): Response
    {
        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $repo->findBy([], ['dateReservation' => 'DESC']),
        ]);
    }

    #[Route('/admin/reservation/dashboard', name: 'app_admin_dashboard')]
    public function adminDashboard(
        Request $request,
        UserRepository $userRepo,
        EvenementRepository $evRepo,
        ReservationRepository $resRepo,
        ProduitRepository $prodRepo,
        ForumPostRepository $postRepo
    ): Response {
        // Variables de contrôle et filtres
        $section = $request->query->get('section', 'events');
        $reservation_search = $request->query->get('reservation_search', '');
        $reservation_sort = $request->query->get('reservation_sort', 'desc');
        $event_search = $request->query->get('event_search', '');
        $event_category = $request->query->get('event_category', '');
        $event_date_search = $request->query->get('event_date_search', '');
        $event_sort = $request->query->get('event_sort', 'id_asc');

        // Récupérer tous les événements
        $evenements = $evRepo->findAll();
        $categories = array_unique(array_map(fn($ev) => $ev->getCategorie(), $evenements));
        sort($categories);

        // Filtrage des événements
        if ($event_search) {
            $evenements = array_filter($evenements, function($ev) use ($event_search) {
                return stripos((string)$ev->getTitre(), (string)$event_search) !== false || stripos((string)$ev->getLieu(), (string)$event_search) !== false;
            });
        }

        // Filtrer par catégorie
        if ($event_category) {
            $evenements = array_filter($evenements, function($ev) use ($event_category) {
                return $ev->getCategorie() === $event_category;
            });
        }

        // Filtrer par date
        if ($event_date_search) {
            $searchDate = \DateTime::createFromFormat('Y-m-d', (string)$event_date_search);
            if ($searchDate) {
                $searchDate->setTime(0, 0, 0);
                $endDate = clone $searchDate;
                $endDate->setTime(23, 59, 59);
                
                $evenements = array_filter($evenements, function($ev) use ($searchDate, $endDate) {
                    $evDate = $ev->getDateEvenement();
                    return $evDate && $evDate >= $searchDate && $evDate <= $endDate;
                });
            }
        }

        // Appliquer le tri
        usort($evenements, function($a, $b) use ($event_sort) {
            switch ($event_sort) {
                case 'id_asc':
                    return $a->getId() <=> $b->getId();
                case 'id_desc':
                    return $b->getId() <=> $a->getId();
                case 'places_asc':
                    return $a->getNbPlaces() <=> $b->getNbPlaces();
                case 'places_desc':
                    return $b->getNbPlaces() <=> $a->getNbPlaces();
                case 'date_asc':
                    return ($a->getDateEvenement() ?? new \DateTime('1970-01-01')) <=> ($b->getDateEvenement() ?? new \DateTime('1970-01-01'));
                case 'date_desc':
                    return ($b->getDateEvenement() ?? new \DateTime('1970-01-01')) <=> ($a->getDateEvenement() ?? new \DateTime('1970-01-01'));
                default:
                    return 0;
            }
        });

        return $this->render('dashboard/index.html.twig', [
            'section' => $section,
            'reservations' => $resRepo->findBy([], ['dateReservation' => 'DESC']),
            'evenements' => $evenements,
            'categories' => $categories,
            'regularUsers' => $userRepo->findAll(),
            'admins' => $userRepo->findAll(),
            'produits' => $prodRepo->findAll(),
            'forumPosts' => $postRepo->findAll(),
            'reservation_search' => $reservation_search,
            'reservation_sort' => $reservation_sort,
            'event_search' => $event_search,
            'event_category' => $event_category,
            'event_date_search' => $event_date_search,
            'event_sort' => $event_sort,
            'search' => $request->query->get('search', ''),
            'sort' => $request->query->get('sort', 'asc'),
            'produit_search' => '', 'produit_sort' => '', 'forum_search' => '', 'forum_sort' => ''
        ]);
    }

    #[Route('/admin/reservation/accepter/{id}', name: 'admin_reservation_accepter')]
    public function adminAccepter(Reservation $reservation, EntityManagerInterface $em, Request $request): Response
    {
        $reservation->setStatut('acceptée');
        $em->flush();
        
        // Si c'est une requête AJAX, retourner du JSON
        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => true, 'message' => 'La réservation de ' . $reservation->getName() . ' a été validée avec succès !']);
        }
        
        $this->addFlash('success', 'La réservation de ' . $reservation->getName() . ' a été validée avec succès !');
        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('app_admin_dashboard', ['section' => 'events']));
    }

    #[Route('/admin/reservation/refuser/{id}', name: 'admin_reservation_refuser')]
    public function adminRefuser(Reservation $reservation, EntityManagerInterface $em, Request $request): Response
    {
        $reservation->setStatut('refusée');
        foreach ($reservation->getSiegesSelectionnes() as $siege) {
            $siege->setIsOccupied(false)->setReservation(null);
        }
        $em->flush();
        
        // Si c'est une requête AJAX, retourner du JSON
        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => true, 'message' => 'La réservation de ' . $reservation->getName() . ' a été refusée avec succès !']);
        }
        
        $this->addFlash('warning', 'La réservation de ' . $reservation->getName() . ' a été refusée avec succès!');
        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('app_admin_dashboard', ['section' => 'events']));
    }

    #[Route('/reservation/delete/{id}', name: 'app_reservation_delete')]
    public function delete(Reservation $reservation, EntityManagerInterface $em, Request $request): Response
    {
        $success = false;
        $message = 'Vous ne pouvez annuler que les réservations en attente.';
        
        if ($reservation->getStatut() === 'en attente') {
            foreach ($reservation->getSiegesSelectionnes() as $siege) { 
                $siege->setIsOccupied(false)->setReservation(null);
            }
            $em->remove($reservation);
            $em->flush();
            $success = true;
            $message = 'Votre réservation a été annulée avec succès !';
        }
        
        // Si c'est une requête AJAX, retourner du JSON
        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => $success, 'message' => $message]);
        }
        
        if ($success) {
            $this->addFlash('success', $message);
        } else {
            $this->addFlash('error', $message);
        }
        return $this->isGranted('ROLE_ADMIN') ? $this->redirectToRoute('app_admin_dashboard') : $this->redirectToRoute('app_mes_reservations');
    }

    #[Route('/reservation/delete-all-history', name: 'app_reservation_delete_all_history')]
    public function deleteAllHistory(EntityManagerInterface $em, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) return $this->redirectToRoute('app_login');

        // Get all reservations for the current user (all statuses)
        $reservations = $em->getRepository(Reservation::class)->findBy([
            'user' => $user
        ]);

        $count = 0;
        
        foreach ($reservations as $reservation) {
            // Only free up seats for "en attente" reservations
            if ($reservation->getStatut() === 'en attente') {
                foreach ($reservation->getSiegesSelectionnes() as $siege) {
                    $siege->setIsOccupied(false)->setReservation(null);
                }
            }
            $em->remove($reservation);
            $count++;
        }
        
        $em->flush();

        $this->addFlash('success', $count . " reservation(s) supprimee(s) de l'historique.");
        return $this->redirectToRoute('app_mes_reservations');
    }
}
