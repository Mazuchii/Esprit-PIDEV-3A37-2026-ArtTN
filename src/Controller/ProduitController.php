<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\CommandeConfirme;
use App\Entity\Produit;
use App\Form\ProduitType;
use App\Repository\CommandeConfirmeRepository;
use App\Repository\CommandeRepository;
use App\Repository\ProduitRepository;
use App\Service\SalesPredictionService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mailer\MailerInterface;
use App\Service\PaymentService;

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
        $sort = $request->query->get('sort', 'price_desc'); // Default sort by price descending

        $queryBuilder = $produitRepository->createQueryBuilder('p');
        if (!empty($q)) {
            $queryBuilder->andWhere('p.nom LIKE :q OR p.description LIKE :q')
                         ->setParameter('q', '%' . $q . '%');
        }

        // Apply sorting
        if ($sort === 'price_asc') {
            $queryBuilder->orderBy('p.prix', 'ASC');
        } elseif ($sort === 'price_desc') {
            $queryBuilder->orderBy('p.prix', 'DESC');
        } else {
            $queryBuilder->orderBy('p.prix', 'DESC'); // Default to descending
        }

        $produits = $queryBuilder->setMaxResults($limit)
                                 ->setFirstResult($offset)
                                 ->getQuery()
                                 ->getResult();

        $totalQueryBuilder = $produitRepository->createQueryBuilder('p');
        if (!empty($q)) {
            $totalQueryBuilder->andWhere('p.nom LIKE :q OR p.description LIKE :q')
                              ->setParameter('q', '%' . $q . '%');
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
            'sort' => $sort,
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
            'form' => $form,
            'modal_type' => 'new'
        ]);
    }

    /**
     * Handle form submission for new product via AJAX
     */
    #[Route('/admin/new/submit', name: 'app_produit_new_submit', methods: ['POST'])]
    public function newSubmit(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $produit = new Produit();
        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();
            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('images_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    // handle exception
                }

                $produit->setImage($newFilename);
            }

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
            'form' => $form,
            'modal_type' => 'edit'
        ]);
    }

    /**
     * Handle form submission for editing a product via AJAX
     */
    #[Route('/admin/{id}/edit/submit', name: 'app_produit_edit_submit', methods: ['POST'])]
    public function editSubmit(Produit $produit, Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $oldImage = $produit->getImage();
        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();
            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('images_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    // handle exception
                }

                $produit->setImage($newFilename);
            }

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
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $user = $this->getUser();
        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Accès réservé à l\'administrateur.');
        }

        $produit = new Produit();
        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('images_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    // handle exception if something happens during file upload
                }

                $produit->setImage($newFilename);
            }

            $entityManager->persist($produit);
            $entityManager->flush();

            $this->addFlash('success', 'Produit créé avec succès!');

            return $this->redirectToRoute('app_dashboard', ['section' => 'produit'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('produit/new.html.twig', [
            'produit' => $produit,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_produit_show', methods: ['GET'])]
    public function show(Produit $produit): Response
    {
        return $this->render('produit/show.html.twig', [
            'produit' => $produit,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_produit_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Produit $produit, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $user = $this->getUser();
        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Accès réservé à l\'administrateur.');
        }

        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('images_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    // handle exception if something happens during file upload
                }

                $produit->setImage($newFilename);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Produit modifié avec succès!');

            return $this->redirectToRoute('app_dashboard', ['section' => 'produit'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('produit/edit.html.twig', [
            'produit' => $produit,
            'form' => $form,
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

            // Use a user-specific cart Commande
            $cartNum = 'cart_' . $user->getId();
            $commande = $entityManager->getRepository(Commande::class)->findOneBy(['num' => $cartNum]);
            if (!$commande) {
                $commande = new Commande();
                $commande->setNum($cartNum);
                $commande->setDate(new \DateTime());
                $commande->setUser($user);
                $entityManager->persist($commande);
                $entityManager->flush();
            }

            // Check if product already in this cart Commande
            $existingCommandeConfirme = $entityManager->getRepository(CommandeConfirme::class)->findOneBy(['commande' => $commande, 'produit' => $produit]);
            if ($existingCommandeConfirme) {
                // Increase quantity
                $newQuantity = $existingCommandeConfirme->getQuantite() + 1;
                $existingCommandeConfirme->setQuantite($newQuantity);
                $existingCommandeConfirme->setPrixTotal($produit->getPrix() * $newQuantity);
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

        // Use the user-specific cart Commande
        $cartNum = 'cart_' . $user->getId();
        $cartCommande = $entityManager->getRepository(Commande::class)->findOneBy(['num' => $cartNum]);
        if (!$cartCommande) {
            $cartCommande = new Commande();
            $cartCommande->setNum($cartNum);
            $cartCommande->setDate(new \DateTime());
            $cartCommande->setUser($user);
            $entityManager->persist($cartCommande);
            $entityManager->flush();
        }

        $commandes = $commandeRepository->createQueryBuilder('c')
            ->leftJoin('c.commandeConfirmes', 'cc')
            ->addSelect('cc')
            ->leftJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('c.user = :user')
            ->andWhere('c.status IS NULL OR c.status = :pending')
            ->setParameter('user', $user)
            ->setParameter('pending', 'pending')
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
                        $existing->setPrixTotal($existing->getPrixTotal() + $cc->getPrixTotal());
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
                        $cc->setPrixTotal($cc->getPrixTotal() + $otherCc->getPrixTotal());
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
        MailerInterface $mailer,
        PaymentService $paymentService
    ): Response {
        if ($this->isCsrfTokenValid('confirm_all', $request->request->get('_token'))) {
            $user = $this->getUser();
            if (!$user || !$user instanceof \App\Entity\User || !$user->getId()) {
                $this->addFlash('error', 'Vous devez être connecté.');
                return $this->redirectToRoute('app_login');
            }

            // Get the current cart
            $cartNum = 'cart_' . $user->getId();
            $cartCommande = $entityManager->getRepository(Commande::class)->findOneBy(['num' => $cartNum]);

            if ($cartCommande && !$cartCommande->getCommandeConfirmes()->isEmpty()) {
                // Create confirmed order
                $orderNumber = 'ORD-' . $user->getId() . '-' . time();
                $confirmedCommande = new Commande();
                $confirmedCommande->setNum($orderNumber);
                $confirmedCommande->setDate(new \DateTime());
                $confirmedCommande->setUser($user);
                $confirmedCommande->setStatus('pending_payment');
                $entityManager->persist($confirmedCommande);

                // Move CommandeConfirmes to confirmed order
                $items = [];
                $totalAmount = 0;
                foreach ($cartCommande->getCommandeConfirmes() as $cc) {
                    $cc->setCommande($confirmedCommande);
                    $items[] = [
                        'name' => $cc->getProduit()->getNom(),
                        'price' => $cc->getPrixTotal() / $cc->getQuantite(),
                        'quantity' => $cc->getQuantite(),
                        'description' => substr($cc->getProduit()->getDescription() ?? '', 0, 100),
                    ];
                    $totalAmount += $cc->getPrixTotal();
                }

                // Create Stripe payment link
                $paymentResult = $paymentService->createPaymentLink($items, $orderNumber, $user->getEmail());
                
                $paymentUrl = null;
                if ($paymentResult['success']) {
                    $paymentUrl = $paymentResult['payment_url'];
                    // Store session ID for verification later
                    $confirmedCommande->setStatus('payment_pending');
                    $confirmedCommande->setNum($paymentResult['session_id'] . '-' . $orderNumber);
                }

                // Remove the old cart
                $entityManager->remove($cartCommande);
                $entityManager->flush();

                // Send confirmation email with payment link
                try {
                    $emailHtml = $this->renderView('emails/order_confirmation.html.twig', [
                        'user' => $user,
                        'orderNumber' => $orderNumber,
                        'items' => $items,
                        'total' => $totalAmount,
                        'paymentUrl' => $paymentUrl,
                    ]);

                    $email = (new Email())
                        ->from('noreply@art.tn')
                        ->to($user->getEmail())
                        ->subject('Confirmation de votre commande - ' . $orderNumber)
                        ->html($emailHtml);

                    $mailer->send($email);
                    
                    $this->addFlash('success', 'Commande confirmée! Un email avec le lien de paiement vous a été envoyé.');
                } catch (\Exception $e) {
                    $this->addFlash('warning', 'Commande confirmée, mais l\'email n\'a pas pu être envoyé. Veuillez vérifier votre adresse email.');
                }

                // Create a new empty cart
                $newCart = new Commande();
                $newCart->setNum($cartNum);
                $newCart->setDate(new \DateTime());
                $newCart->setUser($user);
                $newCart->setStatus('pending');
                $entityManager->persist($newCart);
                $entityManager->flush();

// If payment URL exists, redirect to payment
                if ($paymentUrl) {
                    return $this->redirect($paymentUrl);
                }

                // Stay on cart page to show success message
                return $this->redirectToRoute('app_produit_cart');
            } else {
                $this->addFlash('error', 'Votre panier est vide.');
            }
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
        $commandeConfirme->setPrixTotal($commandeConfirme->getProduit()->getPrix() * $quantity);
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
            ->andWhere('c.status = :confirmed')
            ->setParameter('user', $user)
            ->setParameter('confirmed', 'confirmed')
            ->orderBy('c.date', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('produit/history.html.twig', [
            'confirmedOrders' => $confirmedOrders,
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