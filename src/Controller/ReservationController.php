<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\User;
use App\Form\ReservationType;
use App\Repository\EvenementRepository;
use App\Repository\ForumPostRepository;
use App\Repository\ProduitRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Throwable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ReservationController extends AbstractController
{
    #[Route('/reservation/evenement/{id}', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function reserver(Evenement $evenement, Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $sieges = $this->buildSieges($evenement, $em);
        $occupiedSeatIds = array_column(array_filter($sieges, fn (array $siege) => $siege['isOccupied']), 'id');

        $reservation = (new Reservation())
            ->setEvenement($evenement)
            ->setUser($user)
            ->setDateReservation(new \DateTime())
            ->setStatut('PENDING')
            ->setName(trim(($user->getNom() ?? '') . ' ' . ($user->getPrenom() ?? '')))
            ->setMail($user->getEmail())
            ->setTel($user->getTelephone())
            ->setEventDate($evenement->getDateEvenement());

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $reservation
                ->setName(trim(($user->getNom() ?? '') . ' ' . ($user->getPrenom() ?? '')))
                ->setMail((string) $user->getEmail())
                ->setTel($user->getTelephone())
                ->setEvenement($evenement)
                ->setEventDate($evenement->getDateEvenement())
                ->setDateReservation(new \DateTime())
                ->setStatut('PENDING');

            $selectedSeats = (string) $request->request->get('selected_sieges_ids', '');
            $seatList = array_values(array_unique(array_filter(array_map('trim', explode(',', $selectedSeats)))));

            if (count($seatList) === 0) {
                $this->addFlash('error', 'Veuillez selectionner au moins un siege.');
                return $this->redirectToRoute('app_reservation_new', ['id' => $evenement->getId()]);
            }

            if (array_intersect($seatList, $occupiedSeatIds)) {
                $this->addFlash('error', 'Un des sieges selectionnes vient deja d etre reserve.');
                return $this->redirectToRoute('app_reservation_new', ['id' => $evenement->getId()]);
            }

            $tickets = count($seatList);
            $totalPrice = $this->calculateTotalPrice($evenement, $seatList);
            if ($this->isPromoCodeValid($reservation->getInformations())) {
                $totalPrice *= 0.9;
            }

            $reservation
                ->setNbPlaces($tickets)
                ->setPrixTotal(number_format($totalPrice, 2, '.', ''))
                ->setSelectedSeats(implode(',', $seatList));

            $em->persist($reservation);
            $em->flush();

            $this->addFlash('success', 'Votre reservation a ete creee. Elle est en attente de validation.');
            return $this->redirectToRoute('app_mes_reservations');
        }

        return $this->render('front/evenement/reservation.html.twig', [
            'form' => $form->createView(),
            'evenement' => $evenement,
            'sieges' => $sieges,
        ]);
    }

    #[Route('/mes-reservations', name: 'app_mes_reservations')]
    public function mesReservations(ReservationRepository $repo): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $email = mb_strtolower(trim((string) $user->getEmail()));
        $reservations = $repo->createQueryBuilder('r')
            ->where('LOWER(TRIM(r.clientEmail)) = :email')
            ->setParameter('email', $email)
            ->orderBy('r.reservationDate', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('front/evenement/mes_reservations.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/reservation/pdf/{id}', name: 'app_reservation_pdf')]
    public function generatePdf(Reservation $reservation): Response
    {
        $user = $this->getUser();
        $isOwner = $user instanceof User && $reservation->getClientEmail() === $user->getEmail();
        $isAdmin = $user && $this->isGranted('ROLE_ADMIN');

        if (!$isOwner && !$isAdmin) {
            throw $this->createAccessDeniedException();
        }

        if (!in_array($reservation->getStatut(), ['CONFIRMED', 'acceptée'], true) && !$isAdmin) {
            throw $this->createAccessDeniedException('La reservation doit etre acceptee pour generer le billet.');
        }

        $details = $reservation->getSelectedSeats() ? explode(',', $reservation->getSelectedSeats()) : [];
        $qrText = 'ART.TN #' . $reservation->getId()
            . ' | ' . $reservation->getFullName()
            . ' | ' . $reservation->getEvenement()?->getTitre()
            . ' | ' . ($reservation->getEventDate()?->format('d/m/Y') ?? '')
            . ' | ' . implode(', ', $details)
            . ' | ' . $reservation->getPrixTotal() . ' TND';

        $qrCode = new QrCode($qrText);
        $qrCode->setSize(300);
        $qrCode->setMargin(10);
        $qrCodeBase = 'data:image/svg+xml;base64,' . base64_encode((new SvgWriter())->write($qrCode)->getString());

        $dompdf = new Dompdf(new Options([
            'isRemoteEnabled' => true,
            'defaultFont' => 'Helvetica',
        ]));
        $dompdf->loadHtml($this->renderView('front/evenement/billet_pdf.html.twig', [
            'res' => $reservation,
            'qrCode' => $qrCodeBase,
        ]));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Billet_ArtTN_' . $reservation->getId() . '.pdf"',
        ]);
    }

    #[Route('/admin/reservations', name: 'app_admin_reservation_index')]
    public function adminReservationIndex(ReservationRepository $repo): Response
    {
        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $repo->findBy([], ['reservationDate' => 'DESC']),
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
        $section = $request->query->get('section', 'events');
        $evenements = $evRepo->findAll();
        $categories = array_values(array_filter(array_unique(array_map(fn (Evenement $ev) => $ev->getCategorie(), $evenements))));
        sort($categories);

        return $this->render('dashboard/index.html.twig', [
            'section' => $section,
            'reservations' => $resRepo->findBy([], ['reservationDate' => 'DESC']),
            'evenements' => $evenements,
            'categories' => $categories,
            'regularUsers' => $userRepo->findAll(),
            'admins' => $userRepo->findAll(),
            'produits' => $prodRepo->findAll(),
            'forumPosts' => $postRepo->findAll(),
            'reservation_search' => $request->query->get('reservation_search', ''),
            'reservation_sort' => $request->query->get('reservation_sort', 'desc'),
            'event_search' => $request->query->get('event_search', ''),
            'event_category' => $request->query->get('event_category', ''),
            'event_date_search' => $request->query->get('event_date_search', ''),
            'event_sort' => $request->query->get('event_sort', 'id_asc'),
            'search' => $request->query->get('search', ''),
            'sort' => $request->query->get('sort', 'asc'),
            'produit_search' => '',
            'produit_sort' => '',
            'forum_search' => '',
            'forum_sort' => '',
        ]);
    }

    #[Route('/admin/reservation/accepter/{id}', name: 'admin_reservation_accepter')]
    public function adminAccepter(Reservation $reservation, EntityManagerInterface $em, Request $request, EmailService $emailService): Response
    {
        $reservation->setStatut('CONFIRMED');
        $em->flush();

        $emailSent = true;
        try {
            $emailService->sendReservationAcceptedEmail($reservation);
        } catch (Throwable) {
            $emailSent = false;
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json([
                'success' => true,
                'message' => $emailSent
                    ? 'Reservation validee. Email envoye au client.'
                    : 'Reservation validee, mais l email n a pas pu etre envoye.',
            ]);
        }

        $this->addFlash($emailSent ? 'success' : 'warning', $emailSent
            ? 'Reservation validee. Email envoye au client.'
            : 'Reservation validee, mais l email n a pas pu etre envoye.'
        );

        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('app_dashboard', ['section' => 'reservations']));
    }

    #[Route('/admin/reservation/refuser/{id}', name: 'admin_reservation_refuser')]
    public function adminRefuser(Reservation $reservation, EntityManagerInterface $em, Request $request): Response
    {
        $reservation->setStatut('CANCELLED');
        $em->flush();

        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => true, 'message' => 'Reservation refusee.']);
        }

        $this->addFlash('warning', 'Reservation refusee.');
        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('app_admin_dashboard', ['section' => 'events']));
    }

    #[Route('/reservation/delete/{id}', name: 'app_reservation_delete')]
    public function delete(Reservation $reservation, EntityManagerInterface $em, Request $request): Response
    {
        $success = false;
        $message = 'Vous ne pouvez annuler que les reservations en attente.';

        if (in_array($reservation->getStatut(), ['PENDING', 'en attente'], true)) {
            $em->remove($reservation);
            $em->flush();
            $success = true;
            $message = 'Votre reservation a ete annulee.';
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => $success, 'message' => $message]);
        }

        $this->addFlash($success ? 'success' : 'error', $message);
        return $this->isGranted('ROLE_ADMIN')
            ? $this->redirectToRoute('app_admin_dashboard')
            : $this->redirectToRoute('app_mes_reservations');
    }

    #[Route('/reservation/delete-all-history', name: 'app_reservation_delete_all_history')]
    public function deleteAllHistory(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $reservations = $em->getRepository(Reservation::class)->findBy([
            'clientEmail' => $user->getEmail(),
            'status' => 'PENDING',
        ]);

        foreach ($reservations as $reservation) {
            $em->remove($reservation);
        }

        $em->flush();
        $this->addFlash('success', count($reservations) . ' reservation(s) supprimee(s).');

        return $this->redirectToRoute('app_mes_reservations');
    }

    private function buildSieges(Evenement $evenement, EntityManagerInterface $em): array
    {
        $capacity = Evenement::DEFAULT_CAPACITY;
        $occupiedSeats = $this->getOccupiedSeatIds($evenement, $em);
        $sieges = [];

        for ($index = 0; $index < $capacity; $index++) {
            $row = $this->getSeatRowLabel(intdiv($index, 10));
            $number = ($index % 10) + 1;
            $reference = $row . $number;

            $sieges[] = [
                'id' => $reference,
                'reference' => $reference,
                'isVIP' => $this->isVipSeat($reference),
                'isOccupied' => in_array($reference, $occupiedSeats, true),
            ];
        }

        return $sieges;
    }

    private function getOccupiedSeatIds(Evenement $evenement, EntityManagerInterface $em): array
    {
        $rows = $em->getRepository(Reservation::class)->createQueryBuilder('r')
            ->select('r.selectedSeats')
            ->where('r.evenement = :evenement')
            ->andWhere('r.status IN (:statuts)')
            ->andWhere('r.selectedSeats IS NOT NULL')
            ->setParameter('evenement', $evenement)
            ->setParameter('statuts', ['PENDING', 'CONFIRMED', 'en attente', 'acceptée'])
            ->getQuery()
            ->getScalarResult();

        $occupiedSeats = [];
        foreach ($rows as $row) {
            foreach (explode(',', (string) ($row['selectedSeats'] ?? '')) as $seatId) {
                $seatId = trim($seatId);
                if ($seatId !== '') {
                    $occupiedSeats[] = $seatId;
                }
            }
        }

        return array_values(array_unique($occupiedSeats));
    }

    private function calculateTotalPrice(Evenement $evenement, array $seatList): float
    {
        $basePrice = (float) $evenement->getPrix();
        $total = 0.0;

        foreach ($seatList as $seatId) {
            $total += $basePrice + ($this->isVipSeat($seatId) ? 10.0 : 0.0);
        }

        return $total;
    }

    private function isPromoCodeValid(?string $promoCode): bool
    {
        return strcasecmp(trim((string) $promoCode), 'ArtTn') === 0;
    }

    private function isVipSeat(string $seatId): bool
    {
        if (preg_match('/^[A-Z]+(\d+)$/', $seatId, $matches) !== 1) {
            return false;
        }

        return in_array((int) $matches[1], [1, 10], true);
    }

    private function getSeatRowLabel(int $rowIndex): string
    {
        $label = '';

        do {
            $label = chr(65 + ($rowIndex % 26)) . $label;
            $rowIndex = intdiv($rowIndex, 26) - 1;
        } while ($rowIndex >= 0);

        return $label;
    }
}
