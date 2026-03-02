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
use App\Entity\ForumComment;
use App\Entity\ForumVote;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\Ban;
use App\Entity\User;
use App\Form\BanType;
use App\Repository\BanRepository;
use App\Service\UserPdfService;
use App\Service\CandidatureKpiService;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class DashboardController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
        private EvenementRepository $evenementRepository,
        private ProduitRepository $produitRepository,
        private ReservationRepository $reservationRepository,
        private DemandeJobRepository $demandeJobRepository,
        private SponsorRepository $sponsorRepository,
        private CandidatureKpiService $candidatureKpiService,
        private EntityManagerInterface $entityManager,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(Request $request): Response
    {
        $user = $this->getUser();

        if (!($user instanceof User) || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $section = $request->query->get('section', 'users');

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
            $eventSearch = $request->query->get('event_search', '');
            $eventSort = $request->query->get('event_sort', 'asc');
            
            $qb = $this->evenementRepository->createQueryBuilder('e');
            
            if ($eventSearch) {
                $qb->where('e.titre LIKE :search')
                   ->orWhere('e.categorie LIKE :search')
                   ->orWhere('e.lieu LIKE :search')
                   ->setParameter('search', '%' . $eventSearch . '%');
            }
            
            $qb->orderBy('e.id', $eventSort === 'desc' ? 'DESC' : 'ASC');
            $evenements = $qb->getQuery()->getResult();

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
            $data['event_search'] = $eventSearch;
            $data['event_sort'] = $eventSort;
        } elseif ($section === 'forum') {
            $forumSearch = $request->query->get('forum_search', '');
            $forumSort = $request->query->get('forum_sort', 'asc');
            
            // Only show APPROVED posts
            $qbForum = $this->entityManager->createQueryBuilder()
                ->select('p.id', 'p.postTitle', 'p.postContent', 'p.postViewCount', 'p.postCommentCount',
                         'a.prenom as authorPrenom', 'a.nom as authorNom',
                         'c.communityName', 'p.moderationStatus')
                ->from(ForumPost::class, 'p')
                ->leftJoin('p.postAuthor', 'a')
                ->leftJoin('p.postCommunity', 'c')
                ->where('p.moderationStatus = :approved')
                ->setParameter('approved', 'approved');
            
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

            // Fetch APPROVED comments
            $qbComments = $this->entityManager->createQueryBuilder()
                ->select('c.id', 'c.commentContent', 'c.moderationStatus',
                         'a.prenom as authorPrenom', 'a.nom as authorNom',
                         'p.id as postId', 'p.postTitle')
                ->from(ForumComment::class, 'c')
                ->leftJoin('c.commentAuthor', 'a')
                ->leftJoin('c.commentPost', 'p')
                ->where('c.moderationStatus = :approved')
                ->setParameter('approved', 'approved');
            
            if ($forumSearch) {
                $qbComments->andWhere('c.commentContent LIKE :search')
                           ->orWhere('a.prenom LIKE :search')
                           ->orWhere('a.nom LIKE :search')
                           ->orWhere('p.postTitle LIKE :search')
                           ->setParameter('search', '%' . $forumSearch . '%');
            }
            $qbComments->orderBy('c.id', $forumSort === 'desc' ? 'DESC' : 'ASC');
            $approvedComments = $qbComments->getQuery()->getResult();

            $data['forumPosts'] = $forumPosts;
            $data['approvedComments'] = $approvedComments;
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

        if (!($user instanceof User) || !$this->isGranted('ROLE_ADMIN')) {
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

        if (!($user instanceof User) || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $tokenValue = $request->request->get('_token');
        $token = is_scalar($tokenValue) ? (string) $tokenValue : '';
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

        try {
            $bans = $this->entityManager->getRepository(Ban::class)->findBy(['user' => $userToDelete]);
            foreach ($bans as $ban) {
                $this->entityManager->remove($ban);
            }

            $this->entityManager->remove($userToDelete);
            $this->entityManager->flush();

            $this->addFlash('success', 'Utilisateur supprimé avec succès.');

        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_dashboard');
    }

    #[Route('/dashboard/forum/delete/{id}', name: 'app_dashboard_forum_delete', methods: ['POST'])]
    public function deleteForumPost(int $id, Request $request): Response
    {
        $user = $this->getUser();

        if (!($user instanceof User) || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $tokenValue = $request->request->get('_token');
        $token = is_scalar($tokenValue) ? (string) $tokenValue : '';
        if (!$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('delete_forum_post', $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
        }

        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            $this->addFlash('error', 'Post non trouvé.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
        }

        // Supprimer d'abord les commentaires associés
        $comments = $this->entityManager->getRepository(ForumComment::class)->findBy(['commentPost' => $post]);
        
        // Supprimer les moderation logs associés aux commentaires AVANT de supprimer les commentaires
        $moderationLogRepo = $this->entityManager->getRepository(\App\Entity\ModerationLog::class);
        foreach ($comments as $comment) {
            // Supprimer les moderation logs qui référencent ce commentaire
            $commentLogs = $moderationLogRepo->findBy(['comment' => $comment]);
            foreach ($commentLogs as $log) {
                $this->entityManager->remove($log);
            }
        }
        
        // Supprimer les commentaires
        foreach ($comments as $comment) {
            $this->entityManager->remove($comment);
        }

        // Supprimer les votes du post
        $postVotes = $this->entityManager->getRepository(ForumVote::class)->findBy(['post' => $post]);
        foreach ($postVotes as $vote) {
            $this->entityManager->remove($vote);
        }

        // Supprimer les moderation logs associés au post
        $postLogs = $moderationLogRepo->findBy(['post' => $post]);
        foreach ($postLogs as $log) {
            $this->entityManager->remove($log);
        }

        $this->entityManager->remove($post);
        $this->entityManager->flush();

        $this->addFlash('success', 'Post supprimé avec succès.');

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/moderate/post/{id}/{status}', name: 'app_dashboard_forum_moderate_post', methods: ['POST'])]
    public function moderatePost(int $id, string $status, Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!($user instanceof User) || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé.');
        }

        // Validate CSRF token
        $tokenValue = $request->request->get('_token');
        $token = is_scalar($tokenValue) ? (string) $tokenValue : '';
        if (!$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('moderate_post_' . $id, $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard_moderation');
        }

        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            $this->addFlash('error', 'Post non trouvé.');
            return $this->redirectToRoute('app_dashboard_moderation');
        }

        $post->setModerationStatus($status);
        $post->setModeratedAt(new \DateTime());
        $post->setModeratedBy($user);
        
        $this->entityManager->flush();

        if ($status === 'rejected') {
            $this->addFlash('rejected', 'Post #' . $id . ' a été rejeté.');
        } else {
            $statusText = $status === 'approved' ? 'approuvé' : 'en attente';
            $this->addFlash('success', 'Post #' . $id . ' a été ' . $statusText . '.');
        }

        return $this->redirectToRoute('app_dashboard_moderation');
    }

    #[Route('/dashboard/forum/moderate/comment/{id}/{status}', name: 'app_dashboard_forum_moderate_comment', methods: ['POST'])]
    public function moderateComment(int $id, string $status, Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!($user instanceof User) || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé.');
        }

        // Validate CSRF token
        $tokenValue = $request->request->get('_token');
        $token = is_scalar($tokenValue) ? (string) $tokenValue : '';
        if (!$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('moderate_comment_' . $id, $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard_moderation');
        }

        $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
        if (!$comment) {
            $this->addFlash('error', 'Commentaire non trouvé.');
            return $this->redirectToRoute('app_dashboard_moderation');
        }

        $comment->setModerationStatus($status);
        $comment->setModeratedAt(new \DateTime());
        $comment->setModeratedBy($user);
        
        $this->entityManager->flush();

        $statusText = $status === 'approved' ? 'approuvé' : ($status === 'rejected' ? 'rejeté' : 'en attente');
        $this->addFlash('success', 'Commentaire #' . $id . ' a été ' . $statusText . '.');

        return $this->redirectToRoute('app_dashboard_moderation');
    }

    #[Route('/dashboard/forum/comment/delete/{id}', name: 'app_dashboard_forum_comment_delete', methods: ['POST'])]
    public function deleteForumComment(int $id, Request $request): Response
    {
        $user = $this->getUser();
        if (!($user instanceof User) || !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Accès refusé.');
        }
        
        $tokenValue = $request->request->get('_token');
        $token = is_scalar($tokenValue) ? (string) $tokenValue : '';
        if (!$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('delete_forum_comment', $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
        }
        
        $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
        if (!$comment) {
            $this->addFlash('error', 'Commentaire non trouvé.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
        }
        
        $this->entityManager->remove($comment);
        $this->entityManager->flush();
        $this->addFlash('success', 'Commentaire supprimé.');
        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/profile', name: 'app_profile')]
    public function profile(Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!($user instanceof User)) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);

        $jobApplications = $this->demandeJobRepository->findBy(
            ['candidat_id' => (string)$user->getId()],
            ['id' => 'DESC']
        );

        $this->addFlash('success', 'Test flash - Page loaded');

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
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
        /** @var User|null $user */
        $user = $this->getUser();
        if (!($user instanceof User)) {
            return $this->redirectToRoute('app_login');
        }

        $candidatures = $this->demandeJobRepository->findBy(
            ['candidat_id' => (string)$user->getId()],
            ['id' => 'DESC']
        );
        // Force refresh pour chaque candidature
        foreach ($candidatures as $candidature) {
            $this->entityManager->refresh($candidature);
        }

        return $this->render('demande_job/my_candidatures.html.twig', [
            'candidatures' => $candidatures,
        ]);
    }

    #[Route('/dashboard/fraud', name: 'app_dashboard_fraud')]
    public function fraudDetection(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $fraudUsers = $userRepository->findBy(
            ['isFraud' => true], 
            ['fraudScore' => 'DESC']
        );
        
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

    #[Route('/dashboard/moderation', name: 'app_dashboard_moderation')]
    public function moderationPage(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $allPosts = $this->entityManager->getRepository(ForumPost::class)->findAll();
        
        $pendingPostsList = [];
        $approvedPosts = 0;
        $rejectedPosts = 0;
        
        foreach ($allPosts as $post) {
            $author = $post->getPostAuthor();
            $community = $post->getPostCommunity();
            
            $postData = [
                'id' => $post->getId(),
                'postTitle' => $post->getPostTitle(),
                'postContent' => $post->getPostContent(),
                'moderationStatus' => $post->getModerationStatus(),
                'moderationScore' => $post->getModerationScore(),
                'moderationReason' => $post->getModerationReason(),
                'authorPrenom' => $author ? $author->getPrenom() : null,
                'authorNom' => $author ? $author->getNom() : null,
                'communityName' => $community ? $community->getCommunityName() : null,
            ];
            
            if ($post->getModerationStatus() === 'pending') {
                $pendingPostsList[] = $postData;
            } elseif ($post->getModerationStatus() === 'approved') {
                $approvedPosts++;
            } elseif ($post->getModerationStatus() === 'rejected') {
                $rejectedPosts++;
            }
        }

        $allComments = $this->entityManager->getRepository(ForumComment::class)->findAll();
        
        $pendingCommentsList = [];
        $approvedComments = 0;
        $rejectedComments = 0;
        
        foreach ($allComments as $comment) {
            $author = $comment->getCommentAuthor();
            $post = $comment->getCommentPost();
            
            $commentData = [
                'id' => $comment->getId(),
                'commentContent' => $comment->getCommentContent(),
                'moderationStatus' => $comment->getModerationStatus(),
                'moderationScore' => $comment->getModerationScore(),
                'moderationReason' => $comment->getModerationReason(),
                'authorPrenom' => $author ? $author->getPrenom() : null,
                'authorNom' => $author ? $author->getNom() : null,
                'postId' => $post ? $post->getId() : null,
                'postTitle' => $post ? $post->getPostTitle() : null,
            ];
            
            if ($comment->getModerationStatus() === 'pending') {
                $pendingCommentsList[] = $commentData;
            } elseif ($comment->getModerationStatus() === 'approved') {
                $approvedComments++;
            } elseif ($comment->getModerationStatus() === 'rejected') {
                $rejectedComments++;
            }
        }

        $rejectedList = [];
        
        foreach ($allPosts as $post) {
            if ($post->getModerationStatus() === 'rejected') {
                $author = $post->getPostAuthor();
                $rejectedList[] = [
                    'type' => 'post',
                    'id' => $post->getId(),
                    'content' => $post->getPostTitle(),
                    'author' => $author ? ($author->getPrenom() . ' ' . $author->getNom()) : 'Unknown',
                    'reason' => $post->getModerationReason(),
                ];
            }
        }
        
        foreach ($allComments as $comment) {
            if ($comment->getModerationStatus() === 'rejected') {
                $author = $comment->getCommentAuthor();
                $rejectedList[] = [
                    'type' => 'comment',
                    'id' => $comment->getId(),
                    'content' => $comment->getCommentContent(),
                    'author' => $author ? ($author->getPrenom() . ' ' . $author->getNom()) : 'Unknown',
                    'reason' => $comment->getModerationReason(),
                ];
            }
        }

        return $this->render('dashboard/moderation.html.twig', [
            'totalPosts' => count($allPosts),
            'pendingPosts' => count($pendingPostsList),
            'approvedPosts' => $approvedPosts,
            'rejectedPosts' => $rejectedPosts,
            'pendingPostsList' => $pendingPostsList,
            'pendingComments' => count($pendingCommentsList),
            'approvedComments' => $approvedComments,
            'rejectedComments' => $rejectedComments,
            'pendingCommentsList' => $pendingCommentsList,
            'rejectedList' => $rejectedList,
        ]);
    }

    #[Route('/admin/delete-fraud/{id}', name: 'app_admin_delete_fraud', methods: ['POST'])]
    public function deleteFraudUser(int $id, UserRepository $userRepository, EntityManagerInterface $em, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $submittedTokenValue = $request->request->get('_token');
        $submittedToken = is_scalar($submittedTokenValue) ? (string) $submittedTokenValue : '';
        if (!$this->isCsrfTokenValid('delete_fraud_' . $id, $submittedToken)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard_fraud');
        }
        
        $user = $userRepository->find($id);
        
        if (!$user) {
            $this->addFlash('error', 'Utilisateur non trouvé.');
            return $this->redirectToRoute('app_dashboard_fraud');
        }
        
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

    #[Route('/dashboard/ban/{id}', name: 'app_dashboard_ban')]
    public function banUser(User $user, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($user->isBanned()) {
            $this->addFlash('error', 'Cet utilisateur est déjà banni actuellement.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
        }

        $ban = new Ban();
        $ban->setUser($user);

        $form = $this->createForm(BanType::class, $ban);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($ban);
            $em->flush();

            $this->addFlash('success', "L'utilisateur {$user->getEmail()} a été banni jusqu'au " . $ban->getBannedUntil()->format('d/m/Y H:i'));

            return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
        }

        return $this->render('dashboard/ban.html.twig', [
            'user' => $user,
            'form' => $form->createView()
        ]);
    }

    #[Route('/dashboard/unban/{id}', name: 'app_dashboard_unban')]
    public function unbanUser(User $user, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $activeBan = $user->getActiveBan();
        
        if ($activeBan) {
            $em->remove($activeBan);
            $em->flush();
            $this->addFlash('success', "L'utilisateur {$user->getEmail()} a été débanni.");
        } else {
            $this->addFlash('error', "Aucun bannissement actif trouvé pour cet utilisateur.");
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
    }

    #[Route('/dashboard/users/pdf', name: 'app_dashboard_users_pdf')]
    public function usersPdf(UserPdfService $pdfService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $pdfContent = $pdfService->generateUserListPdf();
        
        $response = new Response($pdfContent);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', 'attachment; filename="utilisateurs_' . date('Y-m-d') . '.pdf"');
        
        return $response;
    }

    #[Route('/dashboard/users/stats', name: 'app_dashboard_users_stats')]
    public function usersStats(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $users = $userRepository->findAll();
        
        $ageGroups = [
            '0-17' => 0,
            '18-25' => 0,
            '26-35' => 0,
            '36-50' => 0,
            '51-65' => 0,
            '65+' => 0,
        ];
        
        $totalAge = 0;
        $ageCount = 0;
        
        $locationStats = [];
        
        foreach ($users as $user) {
            if ($user->getDateNaissance()) {
                $age = $user->getDateNaissance()->diff(new \DateTime())->y;
                $totalAge += $age;
                $ageCount++;
                
                if ($age <= 17) $ageGroups['0-17']++;
                elseif ($age <= 25) $ageGroups['18-25']++;
                elseif ($age <= 35) $ageGroups['26-35']++;
                elseif ($age <= 50) $ageGroups['36-50']++;
                elseif ($age <= 65) $ageGroups['51-65']++;
                else $ageGroups['65+']++;
            }
            
            if ($user->getAdresse()) {
                $ville = trim($user->getAdresse());
                if (!isset($locationStats[$ville])) {
                    $locationStats[$ville] = 0;
                }
                $locationStats[$ville]++;
            }
        }
        
        $averageAge = $ageCount > 0 ? round($totalAge / $ageCount, 1) : 0;
        
        arsort($locationStats);
        
        return $this->render('dashboard/users_stats.html.twig', [
            'total_users' => count($users),
            'age_groups' => $ageGroups,
            'average_age' => $averageAge,
            'location_stats' => $locationStats,
            'users_with_age' => $ageCount,
            'users_without_age' => count($users) - $ageCount,
        ]);
    }

    #[Route('/dashboard/candidatures/stats', name: 'app_dashboard_candidatures_stats')]
    public function candidaturesStats(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $candidatures = $this->demandeJobRepository->findAll();
        $kpi = $this->candidatureKpiService->build($candidatures);

        return $this->render('dashboard/candidatures_stats.html.twig', [
            'kpi' => $kpi,
            'candidatures' => $candidatures,
        ]);
    }
}
