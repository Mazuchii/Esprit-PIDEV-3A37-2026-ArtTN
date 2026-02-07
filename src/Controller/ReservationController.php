<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\User;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class ReservationController extends AbstractController
{
    #[Route('/mes-reservations', name: 'app_mes_reservations')]
    public function mesReservations(ReservationRepository $repo): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            $this->addFlash('error', 'Vous devez être connecté pour voir vos réservations.');
            return $this->redirectToRoute('app_login');
        }

        // POUR L'ADMIN : VOIR TOUTES LES RÉSERVATIONS
        // POUR LES USERS : VOIR SEULEMENT LEURS RÉSERVATIONS
        if ($user->isAdmin()) {
            $reservations = $repo->findAll();
            $isAdmin = true;
        } else {
            $reservations = $repo->findBy(['user' => $user], ['dateReservation' => 'DESC']);
            $isAdmin = false;
        }

        return $this->render('front/evenement/mes_reservations.html.twig', [
            'reservations' => $reservations,
            'isAdmin' => $isAdmin,
        ]);
    }

    #[Route('/reservation/evenement/{id}', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function reserver(Evenement $evenement, Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            $this->addFlash('error', 'Vous devez être connecté pour réserver.');
            return $this->redirectToRoute('app_login');
        }

        // EMPÊCHER L'ADMIN DE RÉSERVER
        if ($user->isAdmin()) {
            $this->addFlash('warning', 'L\'administrateur ne peut pas faire de réservations.');
            return $this->redirectToRoute('app_evenement_front');
        }

        // Vérifier si l'événement a encore des places disponibles
        $totalReserved = $em->getRepository(Reservation::class)->createQueryBuilder('r')
            ->select('SUM(r.nbPlaces)')
            ->where('r.evenement = :evenement')
            ->andWhere('r.statut = :statut')
            ->setParameter('evenement', $evenement)
            ->setParameter('statut', 'acceptée')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $placesDisponibles = $evenement->getNbPlaces() - $totalReserved;

        if ($placesDisponibles <= 0) {
            $this->addFlash('error', 'Désolé, cet événement est complet.');
            return $this->redirectToRoute('app_evenement_details', ['id' => $evenement->getId()]);
        }

        $reservation = new Reservation();
        $reservation->setEvenement($evenement);
        $reservation->setDateReservation(new \DateTimeImmutable());
        $reservation->setStatut('en attente');
        
        // LIER À L'UTILISATEUR CONNECTÉ
        $reservation->setUser($user);
        
        // REMPLIR AUSSI LES CHAMPS TEXTE POUR LA COMPATIBILITÉ
        $reservation->setName($user->getNom());
        $reservation->setSurname($user->getPrenom());
        $reservation->setMail($user->getEmail());
        $reservation->setTel($user->getTelephone());

        $form = $this->createForm(ReservationType::class, $reservation, [
            'places_max' => $placesDisponibles,
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $nbPlacesReservees = $reservation->getNbPlaces();
            
            if ($nbPlacesReservees > $placesDisponibles) {
                $this->addFlash('error', 'Nombre de places insuffisant. Places disponibles : ' . $placesDisponibles);
                return $this->redirectToRoute('app_reservation_new', ['id' => $evenement->getId()]);
            }

            $reservation->setPrixTotal($nbPlacesReservees * $evenement->getPrix());
            
            // Vérifier si l'utilisateur n'a pas déjà réservé pour cet événement
            $existingReservation = $em->getRepository(Reservation::class)->findOneBy([
                'user' => $user,
                'evenement' => $evenement,
                'statut' => 'en attente'
            ]);
            
            if ($existingReservation) {
                $this->addFlash('warning', 'Vous avez déjà une réservation en attente pour cet événement.');
                return $this->redirectToRoute('app_mes_reservations');
            }

            $em->persist($reservation);
            $em->flush();

            $this->addFlash('success', 'Réservation effectuée avec succès ! Elle est en attente de validation.');
            return $this->redirectToRoute('app_mes_reservations');
        }

        return $this->render('front/evenement/reservation.html.twig', [
            'form' => $form->createView(),
            'evenement' => $evenement,
            'user' => $user,
            'places_disponibles' => $placesDisponibles,
        ]);
    }

    #[Route('/reservation/annuler/{id}', name: 'app_reservation_delete')]
    public function annuler(Reservation $reservation, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            $this->addFlash('error', 'Vous devez être connecté pour annuler une réservation.');
            return $this->redirectToRoute('app_login');
        }

        // Vérifier que l'utilisateur peut annuler sa propre réservation (ou est admin)
        if (!$user->isAdmin() && $reservation->getUser() !== $user) {
            $this->addFlash('danger', 'Vous ne pouvez pas annuler cette réservation.');
            return $this->redirectToRoute('app_mes_reservations');
        }

        if ($reservation->getStatut() !== 'en attente') {
            $this->addFlash('danger', 'Action impossible : la réservation a déjà été traitée.');
            return $this->redirectToRoute('app_mes_reservations');
        }

        $em->remove($reservation);
        $em->flush();

        $this->addFlash('success', 'Réservation annulée avec succès.');
        return $this->redirectToRoute('app_mes_reservations');
    }

    // --- PARTIE ADMIN ---

    #[Route('/admin/reservations', name: 'app_admin_reservation_index')]
    public function adminIndex(ReservationRepository $repo): Response
    {
        // VÉRIFIER QUE C'EST L'ADMIN
        $user = $this->getUser();
        if (!$user || !$user->isAdmin()) {
            throw new AccessDeniedException('Accès réservé à l\'administrateur.');
        }

        $reservations = $repo->findAll();

        // Calculer les statistiques
        $stats = [
            'total' => count($reservations),
            'en_attente' => 0,
            'acceptees' => 0,
            'refusees' => 0,
        ];

        foreach ($reservations as $reservation) {
            switch ($reservation->getStatut()) {
                case 'en attente': $stats['en_attente']++; break;
                case 'acceptée': $stats['acceptees']++; break;
                case 'refusée': $stats['refusees']++; break;
            }
        }

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $reservations,
            'stats' => $stats,
        ]);
    }

    #[Route('/admin/reservation/accepter/{id}', name: 'admin_reservation_accepter')]
    public function accepter(int $id, ReservationRepository $repo, EntityManagerInterface $em): Response
    {
        // VÉRIFIER QUE C'EST L'ADMIN
        $user = $this->getUser();
        if (!$user || !$user->isAdmin()) {
            throw new AccessDeniedException('Accès réservé à l\'administrateur.');
        }

        $reservation = $repo->find($id);
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation introuvable.');
        }

        // Vérifier qu'il y a encore des places disponibles
        $evenement = $reservation->getEvenement();
        $totalReserved = $em->getRepository(Reservation::class)->createQueryBuilder('r')
            ->select('SUM(r.nbPlaces)')
            ->where('r.evenement = :evenement')
            ->andWhere('r.statut = :statut')
            ->setParameter('evenement', $evenement)
            ->setParameter('statut', 'acceptée')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $placesDisponibles = $evenement->getNbPlaces() - $totalReserved;

        if ($reservation->getNbPlaces() > $placesDisponibles) {
            $this->addFlash('danger', 'Impossible d\'accepter : plus assez de places disponibles (' . $placesDisponibles . ' restantes).');
            return $this->redirectToRoute('app_admin_reservation_index');
        }

        $reservation->setStatut('acceptée');
        $em->persist($reservation);
        $em->flush();

        $this->addFlash('success', 'La réservation #' . $id . ' a été ACCEPTÉE.');
        return $this->redirectToRoute('app_dashboard', ['section' => 'events']);
    }

    #[Route('/admin/reservation/refuser/{id}', name: 'admin_reservation_refuser')]
    public function refuser(int $id, ReservationRepository $repo, EntityManagerInterface $em): Response
    {
        // VÉRIFIER QUE C'EST L'ADMIN
        $user = $this->getUser();
        if (!$user || !$user->isAdmin()) {
            throw new AccessDeniedException('Accès réservé à l\'administrateur.');
        }

        $reservation = $repo->find($id);
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation introuvable.');
        }

        $reservation->setStatut('refusée');
        $em->persist($reservation);
        $em->flush();

        $this->addFlash('danger', 'La réservation #' . $id . ' a été REFUSÉE.');
        return $this->redirectToRoute('app_admin_reservation_index');
    }

    #[Route('/admin/reservation/voir/{id}', name: 'admin_reservation_show', methods: ['GET'])]
    public function adminShow(int $id, ReservationRepository $repo): Response
    {
        // VÉRIFIER QUE C'EST L'ADMIN
        $user = $this->getUser();
        if (!$user || !$user->isAdmin()) {
            throw new AccessDeniedException('Accès réservé à l\'administrateur.');
        }

        $reservation = $repo->find($id);
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation introuvable.');
        }

        return $this->render('admin/reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }
}