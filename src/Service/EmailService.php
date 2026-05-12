<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Reservation;
use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

class EmailService
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(MAILER_FROM)%')]
        private readonly string $fromEmail,
    ) {
    }

    public function sendPasswordResetEmail(User $user, string $code): void
    {
        $email = (new Email())
            ->from($this->getFromEmail())
            ->to((string) $user->getEmail())
            ->subject('Code de reinitialisation - Museum Digital')
            ->html($this->twig->render('emails/reset_code.html.twig', [
                'user' => $user,
                'code' => $code,
            ]));

        $this->send($email, 'password_reset', [
            'user_id' => $user->getId(),
            'to' => $user->getEmail(),
        ]);
    }

    /**
     * @param array<int, array{name: string, quantity: int, price: float, total: float}> $items
     */
    public function sendPaymentLinkEmail(
        User $user,
        Commande $commande,
        array $items,
        float $total,
        string $paymentUrl
    ): void {
        $email = (new Email())
            ->from($this->getFromEmail())
            ->to((string) $user->getEmail())
            ->subject('Paiement de votre commande #' . $commande->getId() . ' - Museum Digital')
            ->html($this->twig->render('emails/payment_link.html.twig', [
                'user' => $user,
                'commande' => $commande,
                'items' => $items,
                'total' => $total,
                'paymentUrl' => $paymentUrl,
            ]));

        $this->send($email, 'payment_link', [
            'order_id' => $commande->getId(),
            'to' => $user->getEmail(),
            'payment_url' => $paymentUrl,
        ]);
    }

    public function sendReservationAcceptedEmail(Reservation $reservation): void
    {
        $email = (new Email())
            ->from($this->getFromEmail())
            ->to((string) $reservation->getClientEmail())
            ->subject('Votre reservation est acceptee - Art.tn')
            ->html($this->twig->render('emails/reservation_accepted.html.twig', [
                'reservation' => $reservation,
                'evenement' => $reservation->getEvenement(),
            ]));

        $this->send($email, 'reservation_accepted', [
            'reservation_id' => $reservation->getId(),
            'to' => $reservation->getClientEmail(),
        ]);
    }

    private function send(Email $email, string $type, array $context): void
    {
        try {
            $this->mailer->send($email);
            $this->logger->info('Email sent', $context + ['type' => $type]);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Email sending failed', $context + [
                'type' => $type,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    private function getFromEmail(): string
    {
        return $this->fromEmail ?: 'yesmine.chourou@esprit.tn';
    }
}
