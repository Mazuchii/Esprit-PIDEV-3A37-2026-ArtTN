<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\CommandeConfirme;
use App\Entity\Produit;
use App\Form\ProduitType;
use App\Repository\CommandeConfirmeRepository;
use App\Repository\CommandeRepository;
use App\Repository\ProduitRepository;
use App\Service\EmailService;
use App\Service\SalesPredictionService;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;
use Endroid\QrCode\Writer\SvgWriter;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/produit')]
class ProduitController extends AbstractController
{
    #[Route('/', name: 'app_produit_index', methods: ['GET'])]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('produit/index.html.twig', [
            'produits' => $produitRepository->findAll(),
        ]);
    }

    #[Route('/front', name: 'produits_front', methods: ['GET'])]
    public function front(Request $request, ProduitRepository $produitRepository): Response
    {
        $page = $request->query->getInt('page', 1);
        $limit = 3; // Number of products per page
        $offset = ($page - 1) * $limit;
        $q = $request->query->get('q', '');
        $category = strtolower(trim((string) $request->query->get('category', '')));
        $allowedCategories = ['coffrets', 'livres', 'decorations', 'accessoires', 'numerique'];
        if (!in_array($category, $allowedCategories, true)) {
            $category = '';
        }

        $queryBuilder = $produitRepository->createQueryBuilder('p');
        if (!empty($q)) {
            $queryBuilder->andWhere('p.nom LIKE :q OR p.description LIKE :q')
                         ->setParameter('q', '%' . $q . '%');
        }

        if ($category !== '') {
            $queryBuilder->andWhere('LOWER(p.category) = :category')
                         ->setParameter('category', $category);
        }

        $queryBuilder->orderBy('p.id', 'DESC');

        $produits = $queryBuilder->setMaxResults($limit)
                                 ->setFirstResult($offset)
                                 ->getQuery()
                                 ->getResult();

        $totalQueryBuilder = $produitRepository->createQueryBuilder('p');
        if (!empty($q)) {
            $totalQueryBuilder->andWhere('p.nom LIKE :q OR p.description LIKE :q')
                              ->setParameter('q', '%' . $q . '%');
        }
        if ($category !== '') {
            $totalQueryBuilder->andWhere('LOWER(p.category) = :category')
                              ->setParameter('category', $category);
        }
        $totalProduits = $totalQueryBuilder->select('COUNT(p.id)')
                                           ->getQuery()
                                           ->getSingleScalarResult();

        $totalPages = ceil($totalProduits / $limit);

        return $this->render('produit/front.html.twig', [
            'produits' => $produits,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'searchQuery' => $q,
            'category' => $category,
        ]);
    }

    #[Route('/suggestions', name: 'app_produit_suggestions', methods: ['GET'])]
    public function suggestions(Request $request, ProduitRepository $produitRepository): JsonResponse
    {
        $q = $request->query->get('q', '');
        if (empty($q)) {
            return new JsonResponse([]);
        }

        $produits = $produitRepository->createQueryBuilder('p')
            ->where('LOWER(p.nom) LIKE LOWER(:q)')
            ->setParameter('q', $q . '%')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        $suggestions = array_map(fn($p) => $p->getNom(), $produits);

        return new JsonResponse($suggestions);
    }

    /**
     * Modal form for creating a new product - AJAX endpoint
     */
    #[Route('/admin/new/modal', name: 'app_produit_new_modal', methods: ['GET'])]
    public function newModal(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $produit = new Produit();
        $form = $this->createForm(ProduitType::class, $produit);
        
        return $this->render('produit/_form_modal.html.twig', [
            'produit' => $produit,
            'form' => $form->createView(),
            'modal_type' => 'new'
        ]);
    }

    /**
     * Handle form submission for new product via AJAX
     */
    #[Route('/admin/new/submit', name: 'app_produit_new_submit', methods: ['POST'])]
    public function newSubmit(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $produit = new Produit();
        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($produit);
            $entityManager->flush();
            
            return $this->json(['success' => true, 'message' => 'Produit créé avec succès']);
        }
        
        $errors = [];
        foreach ($form as $field) {
            if ($field->isSubmitted() && count($field->getErrors()) > 0) {
                $fieldErrors = [];
                foreach ($field->getErrors(true) as $error) {
                    $fieldErrors[] = $error->getMessage();
                }
                if (!empty($fieldErrors)) {
                    $errors[$field->getName()] = $fieldErrors;
                }
            }
        }
        
        return $this->json(['success' => false, 'errors' => $errors], 400);
    }

    /**
     * Modal form for editing a product - AJAX endpoint
     */
    #[Route('/admin/{id}/edit/modal', name: 'app_produit_edit_modal', methods: ['GET'])]
    public function editModal(Produit $produit): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $form = $this->createForm(ProduitType::class, $produit);
        
        return $this->render('produit/_form_modal.html.twig', [
            'produit' => $produit,
            'form' => $form->createView(),
            'modal_type' => 'edit'
        ]);
    }

    /**
     * Handle form submission for editing a product via AJAX
     */
    #[Route('/admin/{id}/edit/submit', name: 'app_produit_edit_submit', methods: ['POST'])]
    public function editSubmit(Produit $produit, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            
            return $this->json(['success' => true, 'message' => 'Produit modifié avec succès']);
        }
        
        $errors = [];
        foreach ($form as $field) {
            if ($field->isSubmitted() && count($field->getErrors()) > 0) {
                $fieldErrors = [];
                foreach ($field->getErrors(true) as $error) {
                    $fieldErrors[] = $error->getMessage();
                }
                if (!empty($fieldErrors)) {
                    $errors[$field->getName()] = $fieldErrors;
                }
            }
        }
        
        return $this->json(['success' => false, 'errors' => $errors], 400);
    }

    #[Route('/new', name: 'app_produit_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Accès réservé à l\'administrateur.');
        }

        $produit = new Produit();
        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($produit);
            $entityManager->flush();

            $this->addFlash('success', 'Produit créé avec succès!');

            return $this->redirectToRoute('app_dashboard', ['section' => 'produit'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('produit/new.html.twig', [
            'produit' => $produit,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_produit_show', methods: ['GET'])]
    public function show(Produit $produit): Response
    {
        $wikipediaUrl = 'https://en.wikipedia.org/wiki/Special:Search?search=' . rawurlencode((string) $produit->getNom());
        $qrCode = Builder::create()
            ->writer(new SvgWriter())
            ->data($wikipediaUrl)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(new ErrorCorrectionLevelHigh())
            ->size(260)
            ->margin(12)
            ->roundBlockSizeMode(new RoundBlockSizeModeMargin())
            ->build();

        return $this->render('produit/show.html.twig', [
            'produit' => $produit,
            'wikipediaUrl' => $wikipediaUrl,
            'qrCodeDataUri' => $qrCode->getDataUri(),
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_produit_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Produit $produit, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Accès réservé à l\'administrateur.');
        }

        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Produit modifié avec succès!');

            return $this->redirectToRoute('app_dashboard', ['section' => 'produit'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('produit/edit.html.twig', [
            'produit' => $produit,
            'form' => $form->createView(),
            'button_label' => 'Modifier',
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_produit_delete', methods: ['POST'])]
    public function delete(Request $request, Produit $produit, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$produit->getId(), $request->request->get('_token'))) {
            $entityManager->remove($produit);
            $entityManager->flush();

            $this->addFlash('success', 'Produit supprimé avec succès!');
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'produit'], Response::HTTP_SEE_OTHER);
    }

    #[Route('/add-to-cart/{id<\d+>}', name: 'app_produit_add_to_cart', methods: ['POST'])]
    public function addToCart(Request $request, int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        if (!$request->isXmlHttpRequest()) {
            return new JsonResponse(['success' => false, 'message' => 'Requête invalide'], 400);
        }

        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User || !$user->getId()) {
            return new JsonResponse(['success' => false, 'message' => 'Utilisateur non connecté'], 401);
        }

        try {
            $produit = $entityManager->getRepository(Produit::class)->find($id);
            if (!$produit) {
                return new JsonResponse(['success' => false, 'message' => 'Produit non trouvé'], 404);
            }

            $commande = $entityManager->getRepository(Commande::class)->findOneBy([
                'user' => $user,
                'status' => 'PENDING',
            ]);
            if (!$commande) {
                $commande = new Commande();
                $commande->setDate(new \DateTime());
                $commande->setUser($user);
                $commande->setStatus('PENDING');
                $commande->setTotalAmount('0.00');
                $entityManager->persist($commande);
                $entityManager->flush();
            }

            // Check if product already in this cart Commande
            $existingCommandeConfirme = $entityManager->getRepository(CommandeConfirme::class)->findOneBy(['commande' => $commande, 'produit' => $produit]);
            if ($existingCommandeConfirme) {
                // Increase quantity
                $newQuantity = $existingCommandeConfirme->getQuantite() + 1;
                $existingCommandeConfirme->setQuantite($newQuantity);
                // order_items.unit_price = prix unitaire
                // On stocke donc unit_price = prix du produit (pas le total)
                $existingCommandeConfirme->setPrixTotal($produit->getPrix());
                $commande->recalculateTotal();
                $entityManager->flush();

                return new JsonResponse(['success' => true, 'message' => 'Quantité augmentée dans le panier']);
            } else {
                // Create CommandeConfirme for this Commande
                $commandeConfirme = new CommandeConfirme();
                $commandeConfirme->setQuantite(1); // Default quantity 1
                $commandeConfirme->setPrixTotal($produit->getPrix());
                $commandeConfirme->setCommande($commande);
                $commandeConfirme->setProduit($produit);

                $entityManager->persist($commandeConfirme);
                $commande->addCommandeConfirme($commandeConfirme);
                $commande->recalculateTotal();
                $entityManager->flush();

                return new JsonResponse(['success' => true, 'message' => 'Produit ajouté au panier']);
            }
        } catch (\Exception $e) {
            return new JsonResponse(['success' => false, 'message' => 'Erreur lors de l\'ajout au panier'], 500);
        }
    }

    #[Route('/cart', name: 'app_produit_cart', methods: ['GET'])]
    public function cart(CommandeRepository $commandeRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            $this->addFlash('error', 'Vous devez être connecté pour voir le panier.');
            return $this->redirectToRoute('app_login');
        }

        $cartCommande = $entityManager->getRepository(Commande::class)->findOneBy([
            'user' => $user,
            'status' => 'PENDING',
        ]);
        if (!$cartCommande) {
            $cartCommande = new Commande();
            $cartCommande->setDate(new \DateTime());
            $cartCommande->setUser($user);
            $cartCommande->setStatus('PENDING');
            $cartCommande->setTotalAmount('0.00');
            $entityManager->persist($cartCommande);
            $entityManager->flush();
        }

        $commandes = $commandeRepository->createQueryBuilder('c')
            ->leftJoin('c.commandeConfirmes', 'cc')
            ->addSelect('cc')
            ->leftJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('c.user = :user')
            ->andWhere('c.status = :pending')
            ->setParameter('user', $user)
            ->setParameter('pending', 'PENDING')
            ->getQuery()
            ->getResult();

        if (!empty($commandes)) {
            $toRemove = [];
            foreach ($commandes as $commande) {
                if ($commande === $cartCommande) continue;
                foreach ($commande->getCommandeConfirmes() as $cc) {
                    $produit = $cc->getProduit();
                    $existing = null;
                    foreach ($cartCommande->getCommandeConfirmes() as $cartCc) {
                        if ($cartCc->getProduit()->getId() === $produit->getId()) {
                            $existing = $cartCc;
                            break;
                        }
                    }
                    if ($existing) {
                        $existing->setQuantite($existing->getQuantite() + $cc->getQuantite());
                        $existing->setPrixTotal($produit->getPrix());
                        $entityManager->remove($cc);
                    } else {
                        $cc->setCommande($cartCommande);
                    }
                }
                $toRemove[] = $commande;
            }
            foreach ($toRemove as $cmd) {
                $entityManager->remove($cmd);
            }
            $entityManager->flush();

            // Merge duplicate CommandeConfirme in the cartCommande
            $ccs = $cartCommande->getCommandeConfirmes();
            $toRemoveCc = [];
            foreach ($ccs as $cc) {
                $produit = $cc->getProduit();
                foreach ($ccs as $otherCc) {
                    if ($otherCc !== $cc && $otherCc->getProduit()->getId() === $produit->getId() && !in_array($otherCc, $toRemoveCc)) {
                        $cc->setQuantite($cc->getQuantite() + $otherCc->getQuantite());
                        $cc->setPrixTotal($produit->getPrix());
                        $toRemoveCc[] = $otherCc;
                    }
                }
            }
            foreach ($toRemoveCc as $cc) {
                $entityManager->remove($cc);
            }
            $entityManager->flush();

            $commandes = [$cartCommande];
        }

        return $this->render('produit/cart.html.twig', [
            'commandes' => $commandes,
        ]);
    }

    #[Route('/cart/modal', name: 'app_produit_cart_modal', methods: ['GET'])]
    public function cartModal(CommandeRepository $commandeRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            return $this->render('produit/_cart_modal_content.html.twig', [
                'commandes' => [],
                'requiresLogin' => true,
            ], new Response('', Response::HTTP_UNAUTHORIZED));
        }

        $cartCommande = $entityManager->getRepository(Commande::class)->findOneBy([
            'user' => $user,
            'status' => 'PENDING',
        ]);
        if (!$cartCommande) {
            $cartCommande = new Commande();
            $cartCommande->setDate(new \DateTime());
            $cartCommande->setUser($user);
            $cartCommande->setStatus('PENDING');
            $cartCommande->setTotalAmount('0.00');
            $entityManager->persist($cartCommande);
            $entityManager->flush();
        }

        $commandes = $commandeRepository->createQueryBuilder('c')
            ->leftJoin('c.commandeConfirmes', 'cc')
            ->addSelect('cc')
            ->leftJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('c.user = :user')
            ->andWhere('c.status = :pending')
            ->setParameter('user', $user)
            ->setParameter('pending', 'PENDING')
            ->getQuery()
            ->getResult();

        return $this->render('produit/_cart_modal_content.html.twig', [
            'commandes' => $commandes,
            'requiresLogin' => false,
        ]);
    }

    #[Route('/confirm/{id<\d+>}', name: 'app_produit_confirm', methods: ['POST'])]
    public function confirm(Request $request, Commande $commande, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('confirm'.$commande->getId(), $request->request->get('_token'))) {
            // Move CommandeConfirme to CommandeConfirme table (already there, but mark as confirmed)
            // For simplicity, we'll just add a flash message. In a real app, you might have a status field.
            $this->addFlash('success', 'Commande confirmée avec succès!');
        }

        return $this->redirectToRoute('app_produit_cart', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/confirm-all', name: 'app_produit_confirm_all', methods: ['POST'])]
    public function confirmAll(
        Request $request,
        EntityManagerInterface $entityManager,
        StripeService $stripeService,
        EmailService $emailService,
        LoggerInterface $logger
    ): Response
    {
        $isModalRequest = $request->isXmlHttpRequest();

        if ($this->isCsrfTokenValid('confirm_all', $request->request->get('_token'))) {
            $user = $this->getUser();
            if (!$user || !$user instanceof \App\Entity\User || !$user->getId()) {
                if ($isModalRequest) {
                    return $this->json(['success' => false, 'message' => 'Vous devez etre connecte.'], Response::HTTP_UNAUTHORIZED);
                }
                $this->addFlash('error', 'Vous devez être connecté.');
                return $this->redirectToRoute('app_login');
            }

            $cartCommande = $entityManager->getRepository(Commande::class)->findOneBy([
                'user' => $user,
                'status' => 'PENDING',
            ]);

            if ($cartCommande && !$cartCommande->getCommandeConfirmes()->isEmpty()) {
                $items = [];
                $totalAmount = 0.0;
                foreach ($cartCommande->getCommandeConfirmes() as $cc) {
                    $produit = $cc->getProduit();
                    if (!$produit) {
                        continue;
                    }

                    $quantity = (int) $cc->getQuantite();
                    $unitPrice = (float) ($cc->getPrixUnitaire() ?? $produit->getPrix() ?? 0);
                    $lineTotal = $unitPrice * $quantity;
                    $totalAmount += $lineTotal;

                    $items[] = [
                        'name' => (string) $produit->getNom(),
                        'quantity' => $quantity,
                        'price' => $unitPrice,
                        'total' => $lineTotal,
                    ];
                }

                if ($totalAmount <= 0 || $items === []) {
                    if ($isModalRequest) {
                        return $this->json(['success' => false, 'message' => 'Votre panier ne contient aucun produit payable.'], Response::HTTP_BAD_REQUEST);
                    }
                    $this->addFlash('error', 'Votre panier ne contient aucun produit payable.');
                    return $this->redirectToRoute('app_produit_cart');
                }

                $deliveryAddress = trim((string) $request->request->get('delivery_address', ''));
                if ($deliveryAddress === '') {
                    if ($isModalRequest) {
                        return $this->json(['success' => false, 'message' => 'Vous devez remplir l adresse de livraison.'], Response::HTTP_BAD_REQUEST);
                    }
                    $this->addFlash('error', 'Vous devez remplir l adresse de livraison.');
                    return $this->redirectToRoute('app_produit_cart');
                }

                $paymentMode = (string) $request->request->get('payment_method', 'card');
                if ($paymentMode === 'cash_on_delivery') {
                    $confirmedCommande = new Commande();
                    $confirmedCommande->setDate(new \DateTime());
                    $confirmedCommande->setUser($user);
                    $confirmedCommande->setStatus('CONFIRMED');
                    $confirmedCommande->setPaymentMethod('Payer a la livraison');
                    $confirmedCommande->setTotalAmount(number_format($totalAmount, 2, '.', ''));
                    $entityManager->persist($confirmedCommande);
                    $entityManager->flush();

                    foreach ($cartCommande->getCommandeConfirmes() as $cc) {
                        $cc->setCommande($confirmedCommande);
                    }

                    $entityManager->remove($cartCommande);
                    $entityManager->flush();

                    $newCart = new Commande();
                    $newCart->setDate(new \DateTime());
                    $newCart->setUser($user);
                    $newCart->setStatus('PENDING');
                    $newCart->setTotalAmount('0.00');
                    $entityManager->persist($newCart);
                    $entityManager->flush();

                    $logger->info('Order confirmed with cash on delivery', [
                        'order_id' => $confirmedCommande->getId(),
                        'total' => $totalAmount,
                        'email' => $user->getEmail(),
                    ]);

                    if ($isModalRequest) {
                        return $this->json(['success' => true, 'message' => 'Commande validee. Paiement a la livraison selectionne.']);
                    }
                    $this->addFlash('success', 'Commande validee. Paiement a la livraison selectionne.');
                    return $this->redirectToRoute('app_produit_cart', [], Response::HTTP_SEE_OTHER);
                }

                $confirmedCommande = new Commande();
                $confirmedCommande->setDate(new \DateTime());
                $confirmedCommande->setUser($user);
                $confirmedCommande->setStatus('PENDING_PAYMENT');
                $confirmedCommande->setPaymentMethod('Stripe Payment Link');
                $confirmedCommande->setTotalAmount(number_format($totalAmount, 2, '.', ''));
                $entityManager->persist($confirmedCommande);
                $entityManager->flush();

                $successUrl = $this->generateUrl('payment_success', [
                    'order' => $confirmedCommande->getId(),
                ], UrlGeneratorInterface::ABSOLUTE_URL);
                $cancelUrl = $this->generateUrl('payment_cancel', [
                    'order' => $confirmedCommande->getId(),
                ], UrlGeneratorInterface::ABSOLUTE_URL);
                $currency = strtolower($_ENV['STRIPE_CURRENCY'] ?? $_SERVER['STRIPE_CURRENCY'] ?? 'usd');

                try {
                    $paymentUrl = $stripeService->createPaymentLink(
                        $totalAmount,
                        $currency,
                        (int) $confirmedCommande->getId(),
                        $successUrl,
                        $cancelUrl
                    );
                } catch (\Throwable $exception) {
                    $logger->error('Stripe payment link generation failed for order', [
                        'order_id' => $confirmedCommande->getId(),
                        'error' => $exception->getMessage(),
                    ]);

                    if ($isModalRequest) {
                        return $this->json(['success' => false, 'message' => 'Impossible de generer le lien Stripe. Veuillez reessayer.'], Response::HTTP_BAD_GATEWAY);
                    }
                    $this->addFlash('error', 'Impossible de générer le lien Stripe. Veuillez réessayer.');
                    return $this->redirectToRoute('app_produit_cart');
                }

                if (method_exists($confirmedCommande, 'setPaymentLink')) {
                    $confirmedCommande->setPaymentLink($paymentUrl);
                    $entityManager->flush();
                }

                foreach ($cartCommande->getCommandeConfirmes() as $cc) {
                    $cc->setCommande($confirmedCommande);
                }

                $entityManager->remove($cartCommande);
                $entityManager->flush();

                $newCart = new Commande();
                $newCart->setDate(new \DateTime());
                $newCart->setUser($user);
                $newCart->setStatus('PENDING');
                $newCart->setTotalAmount('0.00');
                $entityManager->persist($newCart);
                $entityManager->flush();

                try {
                    $emailService->sendPaymentLinkEmail($user, $confirmedCommande, $items, $totalAmount, $paymentUrl);
                } catch (\Throwable $exception) {
                    $logger->error('Payment link email failed for order', [
                        'order_id' => $confirmedCommande->getId(),
                        'payment_url' => $paymentUrl,
                        'error' => $exception->getMessage(),
                    ]);

                    if ($isModalRequest) {
                        return $this->json(['success' => false, 'message' => 'Commande creee, mais l email de paiement n a pas pu etre envoye.'], Response::HTTP_BAD_GATEWAY);
                    }
                    $this->addFlash('error', 'Commande créée, mais l\'email de paiement n\'a pas pu être envoyé.');
                    return $this->redirectToRoute('app_produit_cart');
                }

                $logger->info('Order confirmed with Stripe payment link email', [
                    'order_id' => $confirmedCommande->getId(),
                    'total' => $totalAmount,
                    'currency' => $currency,
                    'payment_url' => $paymentUrl,
                    'email' => $user->getEmail(),
                ]);

                if ($isModalRequest) {
                    return $this->json(['success' => true, 'message' => 'Commande creee. Un email contenant le lien Stripe vous a ete envoye.']);
                }
                $this->addFlash('success', 'Commande créée. Un email contenant le lien Stripe vous a été envoyé.');
            } else {
                if ($isModalRequest) {
                    return $this->json(['success' => false, 'message' => 'Votre panier est vide.'], Response::HTTP_BAD_REQUEST);
                }
                $this->addFlash('error', 'Votre panier est vide.');
            }
        }

        if ($isModalRequest) {
            return $this->json(['success' => false, 'message' => 'Session expiree. Veuillez reessayer.'], Response::HTTP_BAD_REQUEST);
        }

        return $this->redirectToRoute('app_produit_cart', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/update-cart/{id<\d+>}', name: 'app_produit_update_cart', methods: ['POST'])]
    public function updateCart(Request $request, CommandeConfirme $commandeConfirme, EntityManagerInterface $entityManager): JsonResponse
    {
        $quantity = $request->request->getInt('quantity', 1);
        if ($quantity < 1) {
            $quantity = 1;
        }

        $commandeConfirme->setQuantite($quantity);
        $commandeConfirme->setPrixTotal($commandeConfirme->getProduit()->getPrix());
        $commandeConfirme->getCommande()?->recalculateTotal();
        $entityManager->flush();

        return new JsonResponse(['success' => true, 'subtotal' => $commandeConfirme->getPrixTotal()]);
    }

    #[Route('/remove-from-cart/{id<\d+>}', name: 'app_produit_remove_from_cart', methods: ['POST'])]
    public function removeFromCart(Request $request, CommandeConfirme $commandeConfirme, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($this->isCsrfTokenValid('remove'.$commandeConfirme->getId(), $request->request->get('_token'))) {
            $entityManager->remove($commandeConfirme);
            $entityManager->flush();

            return new JsonResponse(['success' => true]);
        }

        return new JsonResponse(['success' => false, 'message' => 'Token CSRF invalide'], 400);
    }

    #[Route('/history', name: 'app_produit_history', methods: ['GET'])]
    public function history(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            $this->addFlash('error', 'Vous devez être connecté pour voir l\'historique.');
            return $this->redirectToRoute('app_login');
        }

        $confirmedOrders = $entityManager->getRepository(Commande::class)
            ->createQueryBuilder('c')
            ->innerJoin('c.commandeConfirmes', 'cc')
            ->addSelect('cc')
            ->innerJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('c.user = :user')
            ->andWhere('c.status IN (:historyStatuses)')
            ->setParameter('user', $user)
            ->setParameter('historyStatuses', ['CONFIRMED', 'PENDING_PAYMENT', 'CANCELLED'])
            ->orderBy('c.date', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('produit/history.html.twig', [
            'confirmedOrders' => $confirmedOrders,
        ]);
    }

    #[Route('/history/modal', name: 'app_produit_history_modal', methods: ['GET'])]
    public function historyModal(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            return $this->render('produit/_history_modal_content.html.twig', [
                'confirmedOrders' => [],
                'requiresLogin' => true,
            ], new Response('', Response::HTTP_UNAUTHORIZED));
        }

        $confirmedOrders = $entityManager->getRepository(Commande::class)
            ->createQueryBuilder('c')
            ->innerJoin('c.commandeConfirmes', 'cc')
            ->addSelect('cc')
            ->innerJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('c.user = :user')
            ->andWhere('c.status IN (:historyStatuses)')
            ->setParameter('user', $user)
            ->setParameter('historyStatuses', ['CONFIRMED', 'PENDING_PAYMENT', 'CANCELLED'])
            ->orderBy('c.date', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('produit/_history_modal_content.html.twig', [
            'confirmedOrders' => $confirmedOrders,
            'requiresLogin' => false,
        ]);
    }

#[Route('/predict-sales/{id<\d+>}', name: 'app_produit_predict_sales', methods: ['GET'])]
    public function predictSales(Produit $produit, SalesPredictionService $salesPredictionService): Response
    {
        $prediction = $salesPredictionService->predictSales($produit);

        return $this->render('produit/predict_sales.html.twig', [
            'produit' => $produit,
            'prediction' => $prediction,
        ]);
    }

    #[Route('/statistiques', name: 'app_produit_statistiques', methods: ['GET'])]
    public function statistiques(CommandeConfirmeRepository $commandeConfirmeRepository): Response
    {
        // Get statistics by product
        $productStats = $commandeConfirmeRepository->getStatisticsByProduct();
        
        // Get monthly statistics
        $monthlyStats = $commandeConfirmeRepository->getMonthlyStatistics();

        return $this->render('produit/statistiques.html.twig', [
            'productStats' => $productStats,
            'monthlyStats' => $monthlyStats,
        ]);
    }

    #[Route('/pdf', name: 'app_produit_pdf', methods: ['GET'])]
    public function generatePdf(ProduitRepository $produitRepository, CommandeConfirmeRepository $commandeConfirmeRepository): Response
    {
        $produits = $produitRepository->findAll();
        $productStats = $commandeConfirmeRepository->getStatisticsByProduct();
        
        // Calculate totals
        $totalProducts = count($produits);
        $totalQuantity = 0;
        $totalRevenue = 0;
        
        foreach ($productStats as $stat) {
            $totalQuantity += $stat['totalQuantity'];
            $totalRevenue += $stat['totalRevenue'];
        }

        // Generate PDF using Dompdf
        $dompdf = new \Dompdf\Dompdf();
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Liste des Produits - Art.tn</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 20px;
                    color: #333;
                }
                .header {
                    text-align: center;
                    margin-bottom: 30px;
                    border-bottom: 2px solid #3d2410;
                    padding-bottom: 20px;
                }
                .header h1 {
                    color: #3d2410;
                    margin: 0;
                }
                .header p {
                    color: #666;
                    margin: 5px 0;
                }
                .summary {
                    display: flex;
                    justify-content: space-around;
                    margin-bottom: 30px;
                    background: #f5f5f5;
                    padding: 15px;
                    border-radius: 5px;
                }
                .summary-item {
                    text-align: center;
                }
                .summary-value {
                    font-size: 24px;
                    font-weight: bold;
                    color: #3d2410;
                }
                .summary-label {
                    font-size: 12px;
                    color: #666;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 20px;
                }
                th, td {
                    padding: 12px;
                    text-align: left;
                    border-bottom: 1px solid #ddd;
                }
                th {
                    background-color: #3d2410;
                    color: white;
                    font-weight: bold;
                }
                tr:nth-child(even) {
                    background-color: #f9f9f9;
                }
                .price {
                    color: #28a745;
                    font-weight: bold;
                }
                .footer {
                    margin-top: 30px;
                    text-align: center;
                    font-size: 12px;
                    color: #999;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Art.tn - Liste des Produits</h1>
                <p>Date: ' . date('d/m/Y H:i') . '</p>
            </div>
            
            <div class="summary">
                <div class="summary-item">
                    <div class="summary-value">' . $totalProducts . '</div>
                    <div class="summary-label">Total Produits</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">' . $totalQuantity . '</div>
                    <div class="summary-label">Unités Vendues</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">' . number_format($totalRevenue, 2, ',', ' ') . ' DT</div>
                    <div class="summary-label">Revenu Total</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom du Produit</th>
                        <th>Prix</th>
                        <th>Description</th>
                        <th>Quantité Vendue</th>
                        <th>Revenu</th>
                    </tr>
                </thead>
                <tbody>
        ';

        foreach ($produits as $produit) {
            $vendu = 0;
            $revenu = 0;
            foreach ($productStats as $stat) {
                if ($stat['productName'] === $produit->getNom()) {
                    $vendu = $stat['totalQuantity'];
                    $revenu = $stat['totalRevenue'];
                    break;
                }
            }
            
            $html .= '
                    <tr>
                        <td>' . $produit->getId() . '</td>
                        <td>' . htmlspecialchars($produit->getNom()) . '</td>
                        <td class="price">' . number_format($produit->getPrix(), 2, ',', ' ') . ' DT</td>
                        <td>' . htmlspecialchars(substr($produit->getDescription(), 0, 50)) . (strlen($produit->getDescription()) > 50 ? '...' : '') . '</td>
                        <td>' . $vendu . '</td>
                        <td class="price">' . number_format($revenu, 2, ',', ' ') . ' DT</td>
                    </tr>
            ';
        }

        $html .= '
                </tbody>
            </table>

            <div class="footer">
                <p>Généré par Art.tn - ' . date('d/m/Y') . '</p>
            </div>
        </body>
        </html>
        ';

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="produits_arttn_' . date('Ymd') . '.pdf"',
            ]
        );
    }
}
