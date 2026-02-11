<?php

namespace App\Controller;

use App\Form\AdminUserFormType;
use App\Form\ProfileFormType;
use App\Repository\EvenementRepository;
use App\Repository\ProduitRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Repository\DemandeJobRepository;
use App\Repository\SponsorRepository;
use App\Entity\ForumPost;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class DashboardController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
        private EvenementRepository $evenementRepository,
        private ProduitRepository $produitRepository,
        private ReservationRepository $reservationRepository,
        private DemandeJobRepository $demandeJobRepository,
        private SponsorRepository $sponsorRepository,
        private EntityManagerInterface $entityManager,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(Request $request): Response
    {
        $user = $this->getUser();

        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $section = $request->query->get('section', 'users'); // Default to 'users'

        $data = [];

        if ($section === 'produit') {
            $produitSearch = $request->query->get('produit_search', '');
            $produitSort = $request->query->get('produit_sort', 'asc');
            $qb = $this->produitRepository->createQueryBuilder('p');
            if ($produitSearch) {
                $qb->where('p.nom LIKE :search')
                   ->orWhere('p.description LIKE :search')
                   ->setParameter('search', '%' . $produitSearch . '%');
            }
            $qb->orderBy('p.id', $produitSort === 'desc' ? 'DESC' : 'ASC');
            $produits = $qb->getQuery()->getResult();
            $data['produits'] = $produits;
            $data['produit_search'] = $produitSearch;
            $data['produit_sort'] = $produitSort;
        } elseif ($section === 'users') {
            $search = $request->query->get('search', '');
            $sort = $request->query->get('sort', 'asc');

            // Get all users
            $qb = $this->userRepository->createQueryBuilder('u');
            if ($search) {
                $qb->where('u.email LIKE :search')
                   ->orWhere('u.nom LIKE :search')
                   ->orWhere('u.prenom LIKE :search')
                   ->orWhere('u.telephone LIKE :search')
                   ->orWhere('u.adresse LIKE :search')
                   ->setParameter('search', '%' . $search . '%');
            }
            $qb->orderBy('u.id', $sort === 'desc' ? 'DESC' : 'ASC');
            $allUsers = $qb->getQuery()->getResult();

            // Separate admins and regular users
            $admins = [];
            $regularUsers = [];

            foreach ($allUsers as $user) {
                if (in_array('ROLE_ADMIN', $user->getRoles())) {
                    $admins[] = $user;
                } else {
                    $regularUsers[] = $user;
                }
            }

            $data['admins'] = $admins;
            $data['regularUsers'] = $regularUsers;
            $data['search'] = $search;
            $data['sort'] = $sort;
        } elseif ($section === 'events') {
            $evenements = $this->evenementRepository->findAll();

            $reservationSearch = $request->query->get('reservation_search', '');
            $reservationSort = $request->query->get('reservation_sort', 'asc');
            $qbRes = $this->reservationRepository->createQueryBuilder('r');
            if ($reservationSearch) {
                $qbRes->join('r.evenement', 'e')
                      ->where('r.name LIKE :search')
                      ->orWhere('r.surname LIKE :search')
                      ->orWhere('r.mail LIKE :search')
                      ->orWhere('r.tel LIKE :search')
                      ->orWhere('e.titre LIKE :search')
                      ->setParameter('search', '%' . $reservationSearch . '%');
            }
            $qbRes->orderBy('r.id', $reservationSort === 'desc' ? 'DESC' : 'ASC');
            $reservations = $qbRes->getQuery()->getResult();

            $data['evenements'] = $evenements;
            $data['reservations'] = $reservations;
            $data['reservation_search'] = $reservationSearch;
            $data['reservation_sort'] = $reservationSort;
        } elseif ($section === 'forum') {
            $forumSearch = $request->query->get('forum_search', '');
            $forumSort = $request->query->get('forum_sort', 'asc');
            $qbForum = $this->entityManager->createQueryBuilder()
                ->select('p.id', 'p.postTitle', 'p.postContent', 'p.postViewCount', 'p.postCommentCount',
                         'a.prenom as authorPrenom', 'a.nom as authorNom',
                         'c.communityName')
                ->from(ForumPost::class, 'p')
                ->leftJoin('p.postAuthor', 'a')
                ->leftJoin('p.postCommunity', 'c');
            if ($forumSearch) {
                $qbForum->where('p.postTitle LIKE :search')
                        ->orWhere('p.postContent LIKE :search')
                        ->orWhere('a.prenom LIKE :search')
                        ->orWhere('a.nom LIKE :search')
                        ->orWhere('c.communityName LIKE :search')
                        ->setParameter('search', '%' . $forumSearch . '%');
            }
            $qbForum->orderBy('p.id', $forumSort === 'desc' ? 'DESC' : 'ASC');
            $forumPosts = $qbForum->getQuery()->getResult();

            $data['forumPosts'] = $forumPosts;
            $data['forum_search'] = $forumSearch;
            $data['forum_sort'] = $forumSort;
        } elseif ($section === 'candidatures') {
            $candidatureSearch = $request->query->get('candidature_search', '');
            $candidatureSort = $request->query->get('candidature_sort', 'asc');
            $qbCand = $this->demandeJobRepository->createQueryBuilder('d');
            if ($candidatureSearch) {
                $qbCand->leftJoin('d.offre', 'o')
                       ->where('d.candidat_id LIKE :search')
                       ->orWhere('o.titre LIKE :search')
                       ->setParameter('search', '%' . $candidatureSearch . '%');
            }
            $qbCand->orderBy('d.id', $candidatureSort === 'desc' ? 'DESC' : 'ASC');
            $candidatures = $qbCand->getQuery()->getResult();

            $data['candidatures'] = $candidatures;
            $data['candidature_search'] = $candidatureSearch;
            $data['candidature_sort'] = $candidatureSort;
        } elseif ($section === 'sponsor') {
            $sponsorSearch = $request->query->get('sponsor_search', '');
            $qbSpons = $this->sponsorRepository->createQueryBuilder('s');
            if ($sponsorSearch) {
                $qbSpons->where('s.nom LIKE :search')
                       ->orWhere('s.description LIKE :search')
                       ->orWhere('s.email LIKE :search')
                       ->orWhere('s.type LIKE :search')
                       ->setParameter('search', '%' . $sponsorSearch . '%');
            }
            $sponsors = $qbSpons->getQuery()->getResult();
            $data['sponsors'] = $sponsors;
            $data['sponsor_search'] = $sponsorSearch;
        }

        $data['section'] = $section;

        return $this->render('dashboard/index.html.twig', $data);
    }

    #[Route('/dashboard/create-admin', name: 'app_dashboard_create_admin', methods: ['GET', 'POST'])]
    public function createAdmin(Request $request): Response
    {
        $user = $this->getUser();

        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $adminUser = new \App\Entity\User();
        $form = $this->createForm(AdminUserFormType::class, $adminUser);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $existingUser = $this->userRepository->findOneBy(['email' => $adminUser->getEmail()]);
            if ($existingUser) {
                $this->addFlash('error', 'Un utilisateur avec cet email existe déjà.');
                return $this->redirectToRoute('app_dashboard_create_admin');
            }

            $adminUser->setRoles(['ROLE_ADMIN']);
            $adminUser->setPassword($this->passwordHasher->hashPassword($adminUser, $form->get('plainPassword')->getData()));

            $this->entityManager->persist($adminUser);
            $this->entityManager->flush();

            $this->addFlash('success', 'Nouvel administrateur créé avec succès.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
        }

        return $this->render('dashboard/create_admin.html.twig', [
            'adminForm' => $form->createView(),
        ]);
    }

    #[Route('/dashboard/delete/{id}', name: 'app_dashboard_delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $user = $this->getUser();

        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $token = $request->request->get('_token');
        if (!$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('delete_user', $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard');
        }

        $userToDelete = $this->userRepository->find($id);
        if (!$userToDelete) {
            $this->addFlash('error', 'Utilisateur non trouvé.');
            return $this->redirectToRoute('app_dashboard');
        }

        if (in_array('ROLE_ADMIN', $userToDelete->getRoles())) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer un compte administrateur.');
            return $this->redirectToRoute('app_dashboard');
        }

        // Handle foreign key constraints before deletion
        try {
            // Delete related orders (Commande) - since nullable: false
            $commandes = $this->entityManager->getRepository(\App\Entity\Commande::class)->findBy(['user' => $userToDelete]);
            foreach ($commandes as $commande) {
                $this->entityManager->remove($commande);
            }

            // Set user to null for reservations (nullable: true)
            $reservations = $this->entityManager->getRepository(\App\Entity\Reservation::class)->findBy(['user' => $userToDelete]);
            foreach ($reservations as $reservation) {
                $reservation->setUser(null);
            }

            // Delete related forum posts
            $forumPosts = $this->entityManager->getRepository(\App\Entity\ForumPost::class)->findBy(['postAuthor' => $userToDelete]);
            foreach ($forumPosts as $post) {
                $this->entityManager->remove($post);
            }

            // Delete related forum comments
            $forumComments = $this->entityManager->getRepository(\App\Entity\ForumComment::class)->findBy(['commentAuthor' => $userToDelete]);
            foreach ($forumComments as $comment) {
                $this->entityManager->remove($comment);
            }

            // Finally delete the user
            $this->entityManager->remove($userToDelete);
            $this->entityManager->flush();

            $this->addFlash('success', 'Utilisateur supprimé avec succès.');

        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la suppression de l\'utilisateur : ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_dashboard');
    }

    #[Route('/dashboard/forum/delete/{id}', name: 'app_dashboard_forum_delete', methods: ['POST'])]
    public function deleteForumPost(int $id, Request $request): Response
    {
        $user = $this->getUser();

        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $token = $request->request->get('_token');
        if (!$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('delete_forum_post', $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
        }

        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            $this->addFlash('error', 'Post non trouvé.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
        }

        $this->entityManager->remove($post);
        $this->entityManager->flush();

        $this->addFlash('success', 'Post supprimé avec succès.');

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/profile', name: 'app_profile')]
    public function profile(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);

        // Fetch job applications for this user
        $jobApplications = $this->demandeJobRepository->findBy(
            ['candidat_id' => (string)$user->getId()],
            ['id' => 'DESC']
        );

        // Debug: Add a test flash to check if flashes work
        $this->addFlash('success', 'Test flash - Page loaded');

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                // Handle password change
                $plainPassword = $form->get('plainPassword')->getData();
                if ($plainPassword) {
                    $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
                    $user->setPassword($hashedPassword);
                }

                $this->entityManager->flush();

                $this->addFlash('success', 'Profil mis à jour avec succès.');
            } else {
                $this->addFlash('error', 'Erreur dans le formulaire. Vérifiez vos données.');
            }
        }

        return $this->render('profile/index.html.twig', [
            'profileForm' => $form->createView(),
            'jobApplications' => $jobApplications,
        ]);
    }

    #[Route('/candidatures', name: 'app_user_candidatures')]
    public function myCandidatures(): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Fetch job applications for this user
        $candidatures = $this->demandeJobRepository->findBy(
            ['candidat_id' => (string)$user->getId()],
            ['id' => 'DESC']
        );

        return $this->render('demande_job/my_candidatures.html.twig', [
            'candidatures' => $candidatures,
        ]);
    }
        #[Route('/dashboard/fraud', name: 'app_dashboard_fraud')]
    public function fraudDetection(UserRepository $userRepository): Response
    {
        // ✅ Vérification admin
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // ✅ Récupérer les comptes suspects (is_fraud = true)
        $fraudUsers = $userRepository->findBy(
            ['isFraud' => true], 
            ['fraudScore' => 'DESC']
        );
        
        // ✅ Statistiques simples
        $stats = [
            'total' => count($userRepository->findAll()),
            'fraud' => count($fraudUsers),
            'clean' => count($userRepository->findBy(['isFraud' => false]))
        ];
        
        return $this->render('dashboard/fraud.html.twig', [
            'fraud_users' => $fraudUsers,
            'stats' => $stats
        ]);
    }
    #[Route('/admin/delete-fraud/{id}', name: 'app_admin_delete_fraud', methods: ['POST'])]
public function deleteFraudUser(int $id, UserRepository $userRepository, EntityManagerInterface $em, Request $request): Response
{
    $this->denyAccessUnlessGranted('ROLE_ADMIN');
    
    // Vérification CSRF
    $submittedToken = $request->request->get('_token');
    if (!$this->isCsrfTokenValid('delete_fraud_' . $id, $submittedToken)) {
        $this->addFlash('error', 'Token CSRF invalide.');
        return $this->redirectToRoute('app_dashboard_fraud');
    }
    
    $user = $userRepository->find($id);
    
    if (!$user) {
        $this->addFlash('error', 'Utilisateur non trouvé.');
        return $this->redirectToRoute('app_dashboard_fraud');
    }
    
    // ✅ Ne pas supprimer les admins !
    if (in_array('ROLE_ADMIN', $user->getRoles())) {
        $this->addFlash('error', 'Vous ne pouvez pas supprimer un administrateur.');
        return $this->redirectToRoute('app_dashboard_fraud');
    }
    
    $email = $user->getEmail();
    $em->remove($user);
    $em->flush();
    
    $this->addFlash('success', "Le compte frauduleux {$email} a été supprimé.");
    
    return $this->redirectToRoute('app_dashboard_fraud');
}
}

