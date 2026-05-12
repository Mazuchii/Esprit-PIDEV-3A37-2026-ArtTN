<?php

namespace App\Controller;

use App\Entity\ForumComment;
use App\Entity\ForumCommunity;
use App\Entity\ForumPost;
use App\Entity\PostReport;
use App\Entity\Commande;
use App\Entity\User;
use App\Form\AdminUserFormType;
use App\Form\ProfileFormType;
use App\Repository\DemandeJobRepository;
use App\Repository\EvenementRepository;
use App\Repository\ProduitRepository;
use App\Repository\ReservationRepository;
use App\Repository\SponsorRepository;
use App\Repository\UserRepository;
use App\Security\JavaBcryptHasher;
use App\Service\CandidatureKpiService;
use App\Service\FraudDetectionService;
use App\Service\UserPdfService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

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
        private JavaBcryptHasher $javaBcryptHasher
    ) {}

    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(Request $request): Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedException('Acces refuse.');
        }

        $section = $request->query->get('section', 'users');
        $data = ['section' => $section];

        if ($section === 'produit') {
            $search = $request->query->get('produit_search', '');
            $sort = $request->query->get('produit_sort', 'asc');
            $view = $request->query->get('view', 'produits');
            $orderSearch = trim((string) $request->query->get('commande_search', ''));
            $qb = $this->produitRepository->createQueryBuilder('p');
            if ($search !== '') {
                $qb->where('p.nom LIKE :search OR p.description LIKE :search')
                    ->setParameter('search', '%' . $search . '%');
            }

            $orderQb = $this->entityManager->getRepository(Commande::class)->createQueryBuilder('c')
                ->leftJoin('c.user', 'u')
                ->addSelect('u')
                ->orderBy('c.id', 'DESC');

            if ($orderSearch !== '' && ctype_digit($orderSearch)) {
                $orderQb->where('c.id = :orderSearchId OR u.id = :orderSearchId')
                    ->setParameter('orderSearchId', (int) $orderSearch);
            }

            $data += [
                'produits' => $qb->orderBy('p.id', $sort === 'desc' ? 'DESC' : 'ASC')->getQuery()->getResult(),
                'produit_search' => $search,
                'produit_sort' => $sort,
                'product_view' => $view === 'commandes' ? 'commandes' : 'produits',
                'commandes' => $orderQb->getQuery()->getResult(),
                'commande_search' => $orderSearch,
            ];
        } elseif ($section === 'events') {
            $eventSearch = $request->query->get('event_search', '');
            $eventSort = $request->query->get('event_sort', 'asc');
            $eventQb = $this->evenementRepository->createQueryBuilder('e');
            if ($eventSearch !== '') {
                $eventQb->where('e.titre LIKE :search OR e.categorie LIKE :search OR e.lieu LIKE :search')
                    ->setParameter('search', '%' . $eventSearch . '%');
            }

            $data += [
                'evenements' => $eventQb->orderBy('e.id', $eventSort === 'desc' ? 'DESC' : 'ASC')->getQuery()->getResult(),
                'event_search' => $eventSearch,
                'event_sort' => $eventSort,
            ];
        } elseif ($section === 'reservations') {
            $reservationSearch = $request->query->get('reservation_search', '');
            $reservationSort = $request->query->get('reservation_sort', 'asc');
            $reservationQb = $this->reservationRepository->createQueryBuilder('r');
            if ($reservationSearch !== '') {
                $reservationQb->leftJoin('r.evenement', 'e')
                    ->where('r.clientName LIKE :search OR r.clientEmail LIKE :search OR r.clientPhone LIKE :search OR e.titre LIKE :search')
                    ->setParameter('search', '%' . $reservationSearch . '%');
            }

            $data += [
                'reservations' => $reservationQb->orderBy('r.id', $reservationSort === 'desc' ? 'DESC' : 'ASC')->getQuery()->getResult(),
                'reservation_search' => $reservationSearch,
                'reservation_sort' => $reservationSort,
            ];
        } elseif ($section === 'forum') {
            $forumSearch = trim((string) $request->query->get('forum_search', ''));
            $forumSort = (string) $request->query->get('forum_sort', 'asc');
            $postQb = $this->entityManager->getRepository(ForumPost::class)->createQueryBuilder('p')
                ->leftJoin('p.postAuthor', 'author')
                ->leftJoin('p.postCommunity', 'community')
                ->addSelect('author', 'community');

            if ($forumSearch !== '') {
                $postQb
                    ->andWhere('p.postTitre LIKE :forumSearch OR p.postContenu LIKE :forumSearch OR author.prenom LIKE :forumSearch OR author.nom LIKE :forumSearch OR community.name LIKE :forumSearch')
                    ->setParameter('forumSearch', '%' . $forumSearch . '%');
            }

            $posts = $postQb
                ->orderBy('p.postId', $forumSort === 'desc' ? 'DESC' : 'ASC')
                ->getQuery()
                ->getResult();
            $comments = $this->entityManager->getRepository(ForumComment::class)->findAll();
            $categories = $this->entityManager->getRepository(ForumCommunity::class)->findBy([], ['name' => 'ASC']);
            $reports = $this->entityManager->getRepository(PostReport::class)->findBy([], ['createdAt' => 'DESC']);
            $data += [
                'forumPosts' => array_map(fn (ForumPost $post) => [
                    'id' => $post->getId(),
                    'postTitle' => $post->getPostTitle(),
                    'postContent' => $post->getPostContent(),
                    'postViewCount' => $post->getPostViewCount(),
                    'postCommentCount' => $post->getPostCommentCount(),
                    'likes' => $post->getLikes(),
                    'dislikes' => $post->getDislikes(),
                    'reportCount' => $post->getReportCount(),
                    'createdAt' => $post->getPostCreatedAt(),
                    'authorPrenom' => $post->getPostAuthor()?->getPrenom(),
                    'authorNom' => $post->getPostAuthor()?->getNom(),
                    'communityName' => $post->getPostCommunity()?->getCommunityName(),
                    'moderationStatus' => $post->getModerationStatus(),
                ], $posts),
                'approvedComments' => array_map(fn (ForumComment $comment) => [
                    'id' => $comment->getId(),
                    'commentContent' => $comment->getCommentContent(),
                    'moderationStatus' => $comment->getModerationStatus(),
                    'authorPrenom' => $comment->getCommentAuthor()?->getPrenom(),
                    'authorNom' => $comment->getCommentAuthor()?->getNom(),
                    'postId' => $comment->getCommentPost()?->getId(),
                    'postTitle' => $comment->getCommentPost()?->getPostTitle(),
                ], $comments),
                'forum_search' => $forumSearch,
                'forum_sort' => $forumSort,
                'forumCategories' => array_map(fn (ForumCommunity $category) => [
                    'id' => $category->getId(),
                    'icon' => $category->getIcon(),
                    'name' => $category->getName(),
                    'description' => $category->getDescription(),
                    'postCount' => $category->getPosts()->count(),
                ], $categories),
                'forumReports' => array_map(function (PostReport $report): array {
                    $post = $this->entityManager->getRepository(ForumPost::class)->find($report->getPostId());

                    return [
                        'id' => $report->getId(),
                        'postId' => $report->getPostId(),
                        'postTitle' => $post?->getPostTitle() ?? 'Post supprime',
                        'reason' => $report->getReason(),
                        'details' => $report->getDetails(),
                        'status' => $report->getStatus(),
                        'createdAt' => $report->getCreatedAt(),
                    ];
                }, $reports),
                'pendingReportCount' => $this->entityManager->getRepository(PostReport::class)->count(['status' => 'PENDING']),
            ];
        } elseif ($section === 'candidatures') {
            $search = $request->query->get('candidature_search', '');
            $sort = $request->query->get('candidature_sort', 'asc');
            $qb = $this->demandeJobRepository->createQueryBuilder('d')->leftJoin('d.offre', 'o')->addSelect('o');
            if ($search !== '') {
                $qb->where('d.candidat_id LIKE :search OR d.status LIKE :search OR o.titre LIKE :search')
                    ->setParameter('search', '%' . $search . '%');
            }
            $candidatures = $qb->orderBy('d.id', $sort === 'desc' ? 'DESC' : 'ASC')->getQuery()->getResult();
            $candidateIds = [];
            foreach ($candidatures as $candidature) {
                $candidateId = $candidature->getCandidatId();
                if ($candidateId !== null && ctype_digit((string) $candidateId)) {
                    $candidateIds[] = (int) $candidateId;
                }
            }

            $candidateEmails = [];
            if ($candidateIds !== []) {
                $users = $this->userRepository->findBy(['id' => array_values(array_unique($candidateIds))]);
                foreach ($users as $candidateUser) {
                    $candidateEmails[(string) $candidateUser->getId()] = $candidateUser->getEmail();
                }
            }

            $data += [
                'candidatures' => $candidatures,
                'candidate_emails' => $candidateEmails,
                'candidature_search' => $search,
                'candidature_sort' => $sort,
            ];
        } elseif ($section === 'sponsor') {
            $search = $request->query->get('sponsor_search', '');
            $this->sponsorRepository->clearMissingPackReferences();

            $qb = $this->sponsorRepository->createQueryBuilder('s')
                ->leftJoin('s.pack', 'p')
                ->addSelect('p');
            if ($search !== '') {
                $qb->where('s.nom LIKE :search OR s.description LIKE :search OR s.email LIKE :search OR s.type LIKE :search')
                    ->setParameter('search', '%' . $search . '%');
            }
            $sponsors = $qb->getQuery()->getResult();
            $activeSponsors = array_filter($sponsors, fn ($sponsor) => in_array(strtolower(trim((string) $sponsor->getStatus())), ['actif', 'active', 'accepted', 'accepte'], true));
            $sponsorTotalDonations = array_reduce($sponsors, fn (float $total, $sponsor) => $total + (float) ($sponsor->getPack()?->getMontant() ?? 0), 0.0);

            $data += [
                'sponsors' => $sponsors,
                'sponsor_search' => $search,
                'active_sponsors_count' => count($activeSponsors),
                'sponsor_total_donations' => $sponsorTotalDonations,
            ];
        } else {
            $search = $request->query->get('search', '');
            $sort = $request->query->get('sort', 'asc');
            $qb = $this->userRepository->createQueryBuilder('u');
            if ($search !== '') {
                $qb->where('u.email LIKE :search OR u.nom LIKE :search OR u.prenom LIKE :search')
                    ->setParameter('search', '%' . $search . '%');
            }
            $users = $qb->orderBy('u.id', $sort === 'desc' ? 'DESC' : 'ASC')->getQuery()->getResult();
            $data += [
                'admins' => array_values(array_filter($users, fn (User $user) => in_array('ROLE_ADMIN', $user->getRoles(), true))),
                'regularUsers' => array_values(array_filter($users, fn (User $user) => !in_array('ROLE_ADMIN', $user->getRoles(), true))),
                'search' => $search,
                'sort' => $sort,
            ];
        }

        return $this->render('dashboard/index.html.twig', $data);
    }

    #[Route('/dashboard/create-admin', name: 'app_dashboard_create_admin', methods: ['GET', 'POST'])]
    public function createAdmin(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $adminUser = new User();
        $form = $this->createForm(AdminUserFormType::class, $adminUser);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($this->userRepository->findOneBy(['email' => $adminUser->getEmail()])) {
                $this->addFlash('error', 'Un utilisateur avec cet email existe deja.');
                return $this->redirectToRoute('app_dashboard_create_admin');
            }

            if ($this->userRepository->findOneBy(['prenom' => $adminUser->getPrenom()])) {
                $this->addFlash('error', 'Un utilisateur avec ce username existe deja.');
                return $this->redirectToRoute('app_dashboard_create_admin');
            }

            $adminUser->setRoles(['ROLE_ADMIN']);
            $adminUser->setRole('ADMIN');
            $adminUser->setPassword($this->javaBcryptHasher->hash($form->get('plainPassword')->getData()));
            $this->entityManager->persist($adminUser);
            $this->entityManager->flush();

            return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
        }

        return $this->render('dashboard/create_admin.html.twig', [
            'adminForm' => $form->createView(),
        ]);
    }

    #[Route('/dashboard/delete/{id}', name: 'app_dashboard_delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $user = $this->userRepository->find($id);

        if ($user && !$user->isAdmin() && $this->isCsrfTokenValid('delete_user', $request->request->get('_token'))) {
            $this->entityManager->remove($user);
            $this->entityManager->flush();
            $this->addFlash('success', 'Utilisateur supprime.');
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
    }

    #[Route('/dashboard/forum/delete/{id}', name: 'app_dashboard_forum_delete', methods: ['POST'])]
    public function deleteForumPost(int $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);

        if ($post && $this->isCsrfTokenValid('delete_forum_post', $request->request->get('_token'))) {
            $this->entityManager->remove($post);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/produit/commande/{id}/{status}', name: 'app_dashboard_commande_status', methods: ['POST'])]
    public function updateCommandeStatus(Commande $commande, string $status, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (!$this->isCsrfTokenValid('dashboard_order_status', $request->request->get('_token'))) {
            throw new AccessDeniedException('Token CSRF invalide.');
        }

        $allowedStatuses = [
            'confirmed' => 'CONFIRMED',
            'cancelled' => 'CANCELLED',
        ];

        if (!isset($allowedStatuses[$status])) {
            throw $this->createNotFoundException('Statut commande invalide.');
        }

        $commande->setStatus($allowedStatuses[$status]);
        $commande->recalculateTotal();
        $this->entityManager->flush();

        $this->addFlash('success', $status === 'confirmed' ? 'Commande confirmée.' : 'Commande annulée.');

        return $this->redirectToRoute('app_dashboard', [
            'section' => 'produit',
            'view' => 'commandes',
        ]);
    }

    #[Route('/dashboard/forum/moderate/post/{id}/{status}', name: 'app_dashboard_forum_moderate_post', methods: ['POST'])]
    public function moderatePost(int $id, string $status): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        $post?->setModerationStatus($status);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/moderate/comment/{id}/{status}', name: 'app_dashboard_forum_moderate_comment', methods: ['POST'])]
    public function moderateComment(int $id, string $status): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
        $comment?->setModerationStatus($status);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/comment/delete/{id}', name: 'app_dashboard_forum_comment_delete', methods: ['POST'])]
    public function deleteForumComment(int $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
        if ($comment) {
            $this->entityManager->remove($comment);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/category/create', name: 'app_dashboard_forum_category_create', methods: ['POST'])]
    public function createForumCategory(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $name = trim((string) $request->request->get('name'));
        if ($name !== '' && !$this->entityManager->getRepository(ForumCommunity::class)->findOneBy(['name' => $name])) {
            $category = (new ForumCommunity())
                ->setName($name)
                ->setDescription(trim((string) $request->request->get('description')) ?: null)
                ->setIcon(trim((string) $request->request->get('icon')) ?: '🎨');

            $this->entityManager->persist($category);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/category/{id}/update', name: 'app_dashboard_forum_category_update', methods: ['POST'])]
    public function updateForumCategory(int $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $category = $this->entityManager->getRepository(ForumCommunity::class)->find($id);
        $name = trim((string) $request->request->get('name'));
        if ($category instanceof ForumCommunity && $name !== '') {
            $category
                ->setName($name)
                ->setDescription(trim((string) $request->request->get('description')) ?: null)
                ->setIcon(trim((string) $request->request->get('icon')) ?: '🎨');
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/category/{id}/delete', name: 'app_dashboard_forum_category_delete', methods: ['POST'])]
    public function deleteForumCategory(int $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $category = $this->entityManager->getRepository(ForumCommunity::class)->find($id);
        if ($category instanceof ForumCommunity) {
            foreach ($category->getPosts() as $post) {
                $post->setPostCommunity(null);
            }
            $this->entityManager->remove($category);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/report/{id}/resolve', name: 'app_dashboard_forum_report_resolve', methods: ['POST'])]
    public function resolveForumReport(int $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $report = $this->entityManager->getRepository(PostReport::class)->find($id);
        
        if ($report) {
            // Marquer comme résolu puis supprimer du tableau
            $this->entityManager->remove($report);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/report/{id}/delete-post', name: 'app_dashboard_forum_report_delete_post', methods: ['POST'])]
    public function deletePostFromReport(int $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $report = $this->entityManager->getRepository(PostReport::class)->find($id);
        
        if ($report) {
            // Récupérer le post associé
            $post = $this->entityManager->getRepository(ForumPost::class)->find($report->getPostId());
            
            if ($post) {
                // Supprimer tous les signalements liés à ce post
                $allReports = $this->entityManager->getRepository(PostReport::class)->findBy(['postId' => $post->getId()]);
                foreach ($allReports as $r) {
                    $this->entityManager->remove($r);
                }
                
                // Supprimer le post
                $this->entityManager->remove($post);
                $this->entityManager->flush();
            }
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/dashboard/forum/report/{id}/dismiss', name: 'app_dashboard_forum_report_dismiss', methods: ['POST'])]
    public function dismissForumReport(int $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $report = $this->entityManager->getRepository(PostReport::class)->find($id);
        $report?->setStatus('DISMISSED');
        $this->entityManager->flush();

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/profile', name: 'app_profile')]
    public function profile(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $profilePictureFile */
            $profilePictureFile = $form->get('profilePictureFile')->getData();
            if ($profilePictureFile instanceof UploadedFile) {
                $user->setProfilePicture($this->uploadProfilePicture($profilePictureFile));
            }

            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $user->setPassword($this->javaBcryptHasher->hash($plainPassword));
            }
            $this->entityManager->flush();
            $this->addFlash('success', 'Profil mis a jour.');

            if ($this->isGranted('ROLE_ADMIN')) {
                return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
            }
        }

        return $this->render('profile/index.html.twig', [
            'profileForm' => $form->createView(),
            'jobApplications' => $this->demandeJobRepository->findBy(['candidat_id' => (string) $user->getId()], ['id' => 'DESC']),
        ]);
    }

    #[Route('/candidatures', name: 'app_user_candidatures')]
    public function myCandidatures(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('demande_job/my_candidatures.html.twig', [
            'candidatures' => $this->demandeJobRepository->findBy(['candidat_id' => (string) $user->getId()], ['id' => 'DESC']),
        ]);
    }

    #[Route('/dashboard/fraud', name: 'app_dashboard_fraud')]
    public function fraudDetection(FraudDetectionService $fraudDetectionService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $users = $this->userRepository->findAll();
        $fraudUsers = [];

        foreach ($users as $user) {
            $result = $fraudDetectionService->predict($user);
            $user->setFraudScore((int) $result['score']);
            $user->setFraudLevel($result['level']);
            $user->setIsFraud($result['is_fraud']);
            $user->setFraudCheckedAt(new \DateTime());

            if ($result['is_fraud']) {
                $fraudUsers[] = $user;
            }
        }

        return $this->render('dashboard/fraud.html.twig', [
            'fraud_users' => $fraudUsers,
            'stats' => [
                'total' => count($users),
                'fraud' => count($fraudUsers),
                'clean' => count($users) - count($fraudUsers),
            ],
        ]);
    }

    #[Route('/dashboard/moderation', name: 'app_dashboard_moderation')]
    public function moderationPage(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/admin/delete-fraud/{id}', name: 'app_admin_delete_fraud', methods: ['POST'])]
    public function deleteFraudUser(int $id): Response
    {
        return $this->redirectToRoute('app_dashboard_fraud');
    }

    #[Route('/dashboard/ban/{id}', name: 'app_dashboard_ban')]
    public function banUser(User $user): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $user->setIsActive(false);
        $this->entityManager->flush();
        return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
    }

    #[Route('/dashboard/unban/{id}', name: 'app_dashboard_unban')]
    public function unbanUser(User $user): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $user->setIsActive(true);
        $this->entityManager->flush();
        return $this->redirectToRoute('app_dashboard', ['section' => 'users']);
    }

    #[Route('/dashboard/users/pdf', name: 'app_dashboard_users_pdf')]
    public function usersPdf(UserPdfService $pdfService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return new Response($pdfService->generateUserListPdf(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="utilisateurs_' . date('Y-m-d') . '.pdf"',
        ]);
    }

    #[Route('/dashboard/users/stats', name: 'app_dashboard_users_stats')]
    public function usersStats(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $users = $this->userRepository->findAll();

        return $this->render('dashboard/users_stats.html.twig', [
            'total_users' => count($users),
            'age_groups' => ['0-17' => 0, '18-25' => 0, '26-35' => 0, '36-50' => 0, '51-65' => 0, '65+' => 0],
            'average_age' => 0,
            'location_stats' => [],
            'users_with_age' => 0,
            'users_without_age' => count($users),
        ]);
    }

    #[Route('/dashboard/candidatures/stats', name: 'app_dashboard_candidatures_stats')]
    public function candidaturesStats(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $candidatures = $this->demandeJobRepository->findAll();

        return $this->render('dashboard/candidatures_stats.html.twig', [
            'kpi' => $this->candidatureKpiService->build($candidatures),
            'candidatures' => $candidatures,
        ]);
    }

    private function uploadProfilePicture(UploadedFile $file): string
    {
        $uploadDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/profile_pictures';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException(sprintf('Impossible de creer le dossier: %s', $uploadDirectory));
        }

        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeName = trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $originalName), '-');
        $safeName = $safeName !== '' ? strtolower($safeName) : 'profile';
        $extension = $file->guessExtension() ?: 'bin';
        $fileName = sprintf('%s-%s.%s', $safeName, uniqid('', true), $extension);

        $file->move($uploadDirectory, $fileName);

        return 'uploads/profile_pictures/' . $fileName;
    }
}
