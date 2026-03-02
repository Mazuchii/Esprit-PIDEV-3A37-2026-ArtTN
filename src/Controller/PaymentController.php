<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Service\PaymentService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;

class PaymentController extends AbstractController
{
    #[Route('/payment/success', name: 'payment_success', methods: ['GET'])]
    public function success(Request $request, PaymentService $paymentService, EntityManagerInterface $entityManager): Response
    {
        $sessionIdParam = $request->query->get('session_id');
        if (!is_string($sessionIdParam)) {
            throw new BadRequestHttpException('Invalid query parameter: session_id');
        }
        $sessionId = $sessionIdParam;

        $orderNumberParam = $request->query->get('order');
        if (!is_string($orderNumberParam)) {
            throw new BadRequestHttpException('Invalid query parameter: order');
        }
        $orderNumber = $orderNumberParam;

        if (!$sessionId) {
            $this->addFlash('error', 'Session de paiement invalide.');
            return $this->redirectToRoute('app_produit_cart');
        }

        // Verify payment with Stripe
        $result = $paymentService->verifyPayment($sessionId);

        if ($result['success'] && $result['payment_status'] === 'paid') {
            // Update order status in database
            $commandes = $entityManager->getRepository(Commande::class)->findAll();
            foreach ($commandes as $commande) {
                $commandeNum = $commande->getNum();
                if (!is_string($commandeNum)) {
                    continue;
                }

                if (strpos($commandeNum, $orderNumber) !== false || 
                    strpos($commandeNum, $sessionId) !== false) {
                    $commande->setStatus('paid');
                    $entityManager->flush();
                    break;
                }
            }

            $this->addFlash('success', 'Paiement réussi! Merci pour votre commande.');
            return $this->render('payment/success.html.twig', [
                'orderNumber' => $orderNumber,
            ]);
        }

        $this->addFlash('error', 'Le paiement a échoué ou n\'a pas été complété.');
        return $this->redirectToRoute('app_produit_cart');
    }

    #[Route('/payment/cancel', name: 'payment_cancel', methods: ['GET'])]
    public function cancel(Request $request): Response
    {
        $orderNumberParam = $request->query->get('order');
        if (!is_string($orderNumberParam)) {
            throw new BadRequestHttpException('Invalid query parameter: order');
        }
        $orderNumber = $orderNumberParam;

        $this->addFlash('warning', 'Le paiement a été annulé. Vous pouvez réessayer depuis votre panier.');

        return $this->render('payment/cancel.html.twig', [
            'orderNumber' => $orderNumber,
        ]);
    }
}
