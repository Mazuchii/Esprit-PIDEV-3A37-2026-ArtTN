<?php

namespace App\Controller\Admin;

use App\Entity\ForumComment;
use App\Entity\ForumPost;
use App\Entity\ModerationLog;
use App\Repository\ForumCommentRepository;
use App\Repository\ForumPostRepository;
use App\Repository\ModerationLogRepository;
use App\Service\ModerationService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/moderation')]
#[IsGranted('ROLE_ADMIN')]
class ModerationController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private ModerationService $moderationService;
    private ForumCommentRepository $commentRepository;
    private ForumPostRepository $postRepository;
    private ModerationLogRepository $logRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        ModerationService $moderationService,
        ForumCommentRepository $commentRepository,
        ForumPostRepository $postRepository,
        ModerationLogRepository $logRepository
    ) {
        $this->entityManager = $entityManager;
        $this->moderationService = $moderationService;
        $this->commentRepository = $commentRepository;
        $this->postRepository = $postRepository;
        $this->logRepository = $logRepository;
    }

    #[Route('', name: 'admin_moderation_index')]
    public function index(Request $request, PaginatorInterface $paginator): Response
    {
        // Récupération des filtres
        $status = $request->query->get('status', 'all');
        $dateFrom = $request->query->get('date_from');
        $dateTo = $request->query->get('date_to');
        $search = $request->query->get('search');
        $type = $request->query->get('type', 'all'); // 'all', 'posts', 'comments'

        // Construction de la requête pour les commentaires
        $commentQueryBuilder = $this->commentRepository->createQueryBuilder('c')
            ->leftJoin('c.commentAuthor', 'ca')
            ->leftJoin('c.commentPost', 'cp')
            ->addSelect('ca', 'cp');

        if ($status !== 'all') {
            $commentQueryBuilder->andWhere('c.moderationStatus = :status')
                ->setParameter('status', $status);
        } else {
            $commentQueryBuilder->andWhere('c.moderationStatus = :pending OR c.moderationStatus = :rejected')
                ->setParameter('pending', 'pending')
                ->setParameter('rejected', 'rejected');
        }

        if ($dateFrom) {
            $commentQueryBuilder->andWhere('c.commentCreatedAt >= :dateFrom')
                ->setParameter('dateFrom', new \DateTime($dateFrom));
        }

        if ($dateTo) {
            $commentQueryBuilder->andWhere('c.commentCreatedAt <= :dateTo')
                ->setParameter('dateTo', new \DateTime($dateTo . ' 23:59:59'));
        }

        if ($search) {
            $commentQueryBuilder->andWhere('c.commentContent LIKE :search OR ca.email LIKE :search OR cp.postTitle LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $commentQueryBuilder->orderBy('c.commentCreatedAt', 'DESC');

        // Construction de la requête pour les posts
        $postQueryBuilder = $this->postRepository->createQueryBuilder('p')
            ->leftJoin('p.postAuthor', 'pa')
            ->leftJoin('p.postCommunity', 'pc')
            ->addSelect('pa', 'pc');

        if ($status !== 'all') {
            $postQueryBuilder->andWhere('p.moderationStatus = :status')
                ->setParameter('status', $status);
        } else {
            $postQueryBuilder->andWhere('p.moderationStatus = :pending OR p.moderationStatus = :rejected')
                ->setParameter('pending', 'pending')
                ->setParameter('rejected', 'rejected');
        }

        if ($dateFrom) {
            $postQueryBuilder->andWhere('p.postCreatedAt >= :dateFrom')
                ->setParameter('dateFrom', new \DateTime($dateFrom));
        }

        if ($dateTo) {
            $postQueryBuilder->andWhere('p.postCreatedAt <= :dateTo')
                ->setParameter('dateTo', new \DateTime($dateTo . ' 23:59:59'));
        }

        if ($search) {
            $postQueryBuilder->andWhere('p.postTitle LIKE :search OR p.postContent LIKE :search OR pa.email LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $postQueryBuilder->orderBy('p.postCreatedAt', 'DESC');

        // Pagination selon le type
        $comments = null;
        $posts = null;

        if ($type === 'all' || $type === 'comments') {
            $comments = $paginator->paginate(
                $commentQueryBuilder,
                $request->query->getInt('page', 1),
                20
            );
        }

        if ($type === 'all' || $type === 'posts') {
            $posts = $paginator->paginate(
                $postQueryBuilder,
                $request->query->getInt('page', 1),
                20
            );
        }

        // Statistiques
        $stats = $this->getModerationStats();

        return $this->render('admin/moderation/index.html.twig', [
            'comments' => $comments,
            'posts' => $posts,
            'stats' => $stats,
            'current_filters' => [
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'search' => $search,
                'type' => $type,
            ],
        ]);
    }

    #[Route('/stats', name: 'admin_moderation_stats')]
    public function stats(): Response
    {
        $stats = $this->getModerationStats();
        $recentLogs = $this->logRepository->findRecentLogs(20);

        // Données pour les graphiques
        $chartData = [
            'labels' => ['Approuvés', 'Rejetés', 'En attente'],
            'datasets' => [[
                'data' => [$stats['approved_comments'] + $stats['approved_posts'], $stats['rejected_comments'] + $stats['rejected_posts'], $stats['pending_comments'] + $stats['pending_posts']],
                'backgroundColor' => ['#28a745', '#dc3545', '#ffc107'],
            ]]
        ];

        // �?volution sur 30 jours
        $evolutionData = $this->getEvolutionData();

        return $this->render('admin/moderation/stats.html.twig', [
            'stats' => $stats,
            'recentLogs' => $recentLogs,
            'chartData' => $chartData,
            'evolutionData' => $evolutionData,
        ]);
    }

    #[Route('/comment/{id}/moderate', name: 'admin_moderation_comment_moderate', methods: ['POST'])]
    public function moderateComment(int $id, Request $request): JsonResponse
    {
        $comment = $this->commentRepository->find($id);
        if (!$comment) {
            return new JsonResponse(['success' => false, 'message' => 'Commentaire non trouvé'], 404);
        }

        $status = $request->request->get('status');
        $reason = $request->request->get('reason');

        if (!in_array($status, ['approved', 'rejected'])) {
            return new JsonResponse(['success' => false, 'message' => 'Statut invalide'], 400);
        }

        $oldStatus = $comment->getModerationStatus();
        $comment->setModerationStatus($status);
        $comment->setModeratedAt(new \DateTime());
        $comment->setModeratedBy($this->getUser());

        if ($reason) {
            $comment->setModerationReason($reason);
        }

        // Créer le log
        $log = new ModerationLog();
        $log->setComment($comment);
        $log->setUser($comment->getCommentAuthor());
        $log->setModerator($this->getUser());
        $log->setOldStatus($oldStatus);
        $log->setNewStatus($status);
        $log->setScore($comment->getModerationScore());
        $log->setReason($reason ?: 'Modération manuelle par administrateur');

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'comment' => [
                'id' => $comment->getId(),
                'moderationStatus' => $comment->getModerationStatus(),
                'moderationScore' => $comment->getModerationScore(),
                'moderationReason' => $comment->getModerationReason(),
            ]
        ]);
    }

    #[Route('/post/{id}/moderate', name: 'admin_moderation_post_moderate', methods: ['POST'])]
    public function moderatePost(int $id, Request $request): JsonResponse
    {
        $post = $this->postRepository->find($id);
        if (!$post) {
            return new JsonResponse(['success' => false, 'message' => 'Post non trouvé'], 404);
        }

        $status = $request->request->get('status');
        $reason = $request->request->get('reason');

        if (!in_array($status, ['approved', 'rejected'])) {
            return new JsonResponse(['success' => false, 'message' => 'Statut invalide'], 400);
        }

        $oldStatus = $post->getModerationStatus();
        $post->setModerationStatus($status);
        $post->setModeratedAt(new \DateTime());
        $post->setModeratedBy($this->getUser());

        if ($reason) {
            $post->setModerationReason($reason);
        }

        // Créer le log
        $log = new ModerationLog();
        $log->setPost($post);
        $log->setUser($post->getPostAuthor());
        $log->setModerator($this->getUser());
        $log->setOldStatus($oldStatus);
        $log->setNewStatus($status);
        $log->setScore($post->getModerationScore());
        $log->setReason($reason ?: 'Modération manuelle par administrateur');

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'post' => [
                'id' => $post->getId(),
                'moderationStatus' => $post->getModerationStatus(),
                'moderationScore' => $post->getModerationScore(),
                'moderationReason' => $post->getModerationReason(),
            ]
        ]);
    }

    #[Route('/comment/{id}/reanalyze', name: 'admin_moderation_comment_reanalyze', methods: ['POST'])]
    public function reanalyzeComment(int $id): JsonResponse
    {
        $comment = $this->commentRepository->find($id);
        if (!$comment) {
            return new JsonResponse(['success' => false, 'message' => 'Commentaire non trouvé'], 404);
        }

        // Réanalyser le contenu
        $analysis = $this->moderationService->analyze($comment->getCommentContent());

        $oldStatus = $comment->getModerationStatus();
        $comment->setModerationStatus($analysis['status']);
        $comment->setModerationScore($analysis['score']);
        $comment->setModerationReason(implode('; ', $analysis['reasons']));
        $comment->setModeratedAt(new \DateTime());

        // Créer le log
        $log = new ModerationLog();
        $log->setComment($comment);
        $log->setUser($comment->getCommentAuthor());
        $log->setModerator($this->getUser());
        $log->setOldStatus($oldStatus);
        $log->setNewStatus($analysis['status']);
        $log->setScore($analysis['score']);
        $log->setReason('Réanalyse manuelle');
        $log->setDetails([
            'reanalysis' => true,
            'old_status' => $oldStatus,
            'analysis_details' => $analysis,
        ]);

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'comment' => [
                'id' => $comment->getId(),
                'moderationStatus' => $comment->getModerationStatus(),
                'moderationScore' => $comment->getModerationScore(),
                'moderationReason' => $comment->getModerationReason(),
            ]
        ]);
    }

    #[Route('/post/{id}/reanalyze', name: 'admin_moderation_post_reanalyze', methods: ['POST'])]
    public function reanalyzePost(int $id): JsonResponse
    {
        $post = $this->postRepository->find($id);
        if (!$post) {
            return new JsonResponse(['success' => false, 'message' => 'Post non trouvé'], 404);
        }

        // Réanalyser le contenu
        $analysis = $this->moderationService->analyzeText($post->getPostContent());

        $oldStatus = $post->getModerationStatus();
        $post->setModerationStatus($analysis['status']);
        $post->setModerationScore($analysis['score']);
        $post->setModerationReason(implode('; ', $analysis['reasons']));
        $post->setModeratedAt(new \DateTime());

        // Créer le log
        $log = new ModerationLog();
        $log->setPost($post);
        $log->setUser($post->getPostAuthor());
        $log->setModerator($this->getUser());
        $log->setOldStatus($oldStatus);
        $log->setNewStatus($analysis['status']);
        $log->setScore($analysis['score']);
        $log->setReason('Réanalyse manuelle');
        $log->setDetails([
            'reanalysis' => true,
            'old_status' => $oldStatus,
            'analysis_details' => $analysis,
        ]);

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'post' => [
                'id' => $post->getId(),
                'moderationStatus' => $post->getModerationStatus(),
                'moderationScore' => $post->getModerationScore(),
                'moderationReason' => $post->getModerationReason(),
            ]
        ]);
    }

    #[Route('/bulk-moderate', name: 'admin_moderation_bulk_moderate', methods: ['POST'])]
    public function bulkModerate(Request $request): JsonResponse
    {
        $commentIds = $request->request->get('comment_ids', []);
        $status = $request->request->get('status');
        $reason = $request->request->get('reason');

        if (empty($commentIds) || !in_array($status, ['approved', 'rejected'])) {
            return new JsonResponse(['success' => false, 'message' => 'Paramètres invalides'], 400);
        }

        $comments = $this->commentRepository->findBy(['id' => $commentIds]);
        $processed = 0;
        $updatedComments = [];

        foreach ($comments as $comment) {
            $oldStatus = $comment->getModerationStatus();
            $comment->setModerationStatus($status);
            $comment->setModeratedAt(new \DateTime());
            $comment->setModeratedBy($this->getUser());

            if ($reason) {
                $comment->setModerationReason($reason);
            }

            // Créer le log
            $log = new ModerationLog();
            $log->setComment($comment);
            $log->setUser($comment->getCommentAuthor());
            $log->setModerator($this->getUser());
            $log->setOldStatus($oldStatus);
            $log->setNewStatus($status);
            $log->setScore($comment->getModerationScore());
            $log->setReason($reason ?: 'Modération en masse par administrateur');

            $this->entityManager->persist($log);
            $processed++;

            $updatedComments[] = [
                'id' => $comment->getId(),
                'moderationStatus' => $comment->getModerationStatus(),
                'moderationScore' => $comment->getModerationScore(),
                'moderationReason' => $comment->getModerationReason(),
            ];
        }

        $this->entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'processed' => $processed,
            'comments' => $updatedComments,
        ]);
    }

    private function getModerationStats(): array
    {
        $totalComments = $this->commentRepository->count([]);
        $approvedComments = $this->commentRepository->count(['moderationStatus' => 'approved']);
        $rejectedComments = $this->commentRepository->count(['moderationStatus' => 'rejected']);
        $pendingComments = $this->commentRepository->count(['moderationStatus' => 'pending']);

        $totalPosts = $this->postRepository->count([]);
        $approvedPosts = $this->postRepository->count(['moderationStatus' => 'approved']);
        $rejectedPosts = $this->postRepository->count(['moderationStatus' => 'rejected']);
        $pendingPosts = $this->postRepository->count(['moderationStatus' => 'pending']);

        $totalContent = $totalComments + $totalPosts;
        $totalPending = $pendingComments + $pendingPosts;
        $approvalRate = $totalContent > 0 ? round((($approvedComments + $approvedPosts) / $totalContent) * 100, 1) : 0;

        return [
            'total_comments' => $totalComments,
            'approved_comments' => $approvedComments,
            'rejected_comments' => $rejectedComments,
            'pending_comments' => $pendingComments,
            'total_posts' => $totalPosts,
            'approved_posts' => $approvedPosts,
            'rejected_posts' => $rejectedPosts,
            'pending_posts' => $pendingPosts,
            'total_pending' => $totalPending,
            'approval_rate' => $approvalRate,
        ];
    }

    private function getEvolutionData(): array
    {
        $dates = [];
        $approved = [];
        $rejected = [];
        $pending = [];

        // Générer les 30 derniers jours
        for ($i = 29; $i >= 0; $i--) {
            $date = new \DateTime("-{$i} days");
            $dates[] = $date->format('d/m');

            $startOfDay = new \DateTime($date->format('Y-m-d') . ' 00:00:00');
            $endOfDay = new \DateTime($date->format('Y-m-d') . ' 23:59:59');

            $approved[] = $this->getCommentsCountByDateAndStatus($startOfDay, $endOfDay, 'approved');
            $rejected[] = $this->getCommentsCountByDateAndStatus($startOfDay, $endOfDay, 'rejected');
            $pending[] = $this->getCommentsCountByDateAndStatus($startOfDay, $endOfDay, 'pending');
        }

        return [
            'dates' => $dates,
            'approved' => $approved,
            'rejected' => $rejected,
            'pending' => $pending,
        ];
    }

    private function getCommentsCountByDateAndStatus(\DateTime $start, \DateTime $end, string $status): int
    {
        return $this->commentRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.commentCreatedAt BETWEEN :start AND :end')
            ->andWhere('c.moderationStatus = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
