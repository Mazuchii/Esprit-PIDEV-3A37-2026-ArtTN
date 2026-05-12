<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Service\PaymentService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PaymentController extends AbstractController
{
    #[Route('/payment/success', name: 'payment_success', methods: ['GET'])]
    public function success(
        Request $request,
        PaymentService $paymentService,
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ): Response {
        $sessionId = $request->query->get('session_id');
        $orderNumber = $request->query->get('order');

        if (!$sessionId && $orderNumber && ctype_digit((string) $orderNumber)) {
            $commande = $entityManager->getRepository(Commande::class)->find((int) $orderNumber);

            if ($commande && $commande->getStatus() === 'PENDING_PAYMENT') {
                $commande->setStatus('CONFIRMED');
                $commande->setPaymentMethod('Stripe Payment Link');
                $commande->recalculateTotal();
                $entityManager->flush();

                $logger->info('Stripe payment link success redirect processed', [
                    'order_id' => $commande->getId(),
                ]);

                $this->addFlash('success', 'Paiement reussi! Merci pour votre commande.');
                return $this->render('payment/success.html.twig', [
                    'orderNumber' => $orderNumber,
                ]);
            }
        }

        if ($sessionId) {
            $result = $paymentService->verifyPayment($sessionId);

            if ($result['success'] && $result['payment_status'] === 'paid') {
                $user = $this->getUser();
                $commande = $entityManager->getRepository(Commande::class)->findOneBy([
                    'user' => $user,
                    'status' => 'PENDING',
                ]);

                if ($commande) {
                    $commande->setStatus('CONFIRMED');
                    $commande->setPaymentMethod('Stripe');
                    $commande->recalculateTotal();
                    $entityManager->flush();
                }

                $this->addFlash('success', 'Paiement reussi! Merci pour votre commande.');
                return $this->render('payment/success.html.twig', [
                    'orderNumber' => $orderNumber,
                ]);
            }
        }

        $this->addFlash('error', 'Le paiement a echoue ou n\'a pas ete complete.');
        return $this->redirectToRoute('app_produit_cart');
    }

    #[Route('/payment/cancel', name: 'payment_cancel', methods: ['GET'])]
    public function cancel(Request $request): Response
    {
        $orderNumber = $request->query->get('order');

        $this->addFlash('warning', 'Le paiement a ete annule. Vous pouvez reessayer depuis votre panier.');

        return $this->render('payment/cancel.html.twig', [
            'orderNumber' => $orderNumber,
        ]);
    }
}
