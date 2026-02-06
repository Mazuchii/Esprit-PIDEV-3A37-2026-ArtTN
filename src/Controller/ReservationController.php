<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ReservationController extends AbstractController
{
    #[Route('/mes-reservations', name: 'app_mes_reservations')]
    public function mesReservations(ReservationRepository $repo): Response
    {
        return $this->render('front/evenement/mes_reservations.html.twig', [
            'reservations' => $repo->findAll(),
        ]);
    }

    #[Route('/reservation/evenement/{id}', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function reserver(Evenement $evenement, Request $request, EntityManagerInterface $em): Response
    {
        $reservation = new Reservation();
        $reservation->setEvenement($evenement);
        $reservation->setDateReservation(new \DateTimeImmutable());
        $reservation->setStatut('en attente'); 

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Vérifier la disponibilité des places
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
                $this->addFlash('error', 'Nombre de places insuffisant. Places disponibles : ' . $placesDisponibles);
                return $this->redirectToRoute('app_reservation_new', ['id' => $evenement->getId()]);
            }

            $reservation->setPrixTotal($reservation->getNbPlaces() * $evenement->getPrix());
            $em->persist($reservation);
            $em->flush();

            $this->addFlash('success', 'Réservation effectuée, en attente de validation.');
            return $this->redirectToRoute('app_mes_reservations');
        }

        return $this->render('front/evenement/reservation.html.twig', [
            'form' => $form->createView(),
            'evenement' => $evenement
        ]);
    }

    #[Route('/reservation/annuler/{id}', name: 'app_reservation_delete')]
    public function annuler(Reservation $reservation, EntityManagerInterface $em): Response
    {
        if ($reservation->getStatut() !== 'en attente') {
            $this->addFlash('danger', 'Action impossible : déjà traitée.');
            return $this->redirectToRoute('app_mes_reservations');
        }

        $em->remove($reservation);
        $em->flush();

        $this->addFlash('success', 'Réservation annulée.');
        return $this->redirectToRoute('app_mes_reservations');
    }

    // --- PARTIE ADMIN ---

    #[Route('/admin/reservations', name: 'app_admin_reservation_index')]
    public function adminIndex(ReservationRepository $repo): Response
    {
        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $repo->findAll(),
        ]);
    }

    #[Route('/admin/reservation/accepter/{id}', name: 'admin_reservation_accepter')]
    public function accepter(int $id, ReservationRepository $repo, EntityManagerInterface $em): Response
    {
        $reservation = $repo->find($id);
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation introuvable.');
        }

        $reservation->setStatut('acceptée');
        $em->persist($reservation); // Force la prise en compte
        $em->flush();

        $this->addFlash('success', 'La réservation #' . $id . ' a été ACCEPTÉE.');
        return $this->redirectToRoute('app_admin_reservation_index');
    }

    #[Route('/admin/reservation/refuser/{id}', name: 'admin_reservation_refuser')]
    public function refuser(int $id, ReservationRepository $repo, EntityManagerInterface $em): Response
    {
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
}