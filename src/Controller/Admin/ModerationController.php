<?php

namespace App\Controller\Admin;

use App\Entity\ForumComment;
use App\Entity\ForumPost;
use App\Repository\ForumCommentRepository;
use App\Repository\ForumPostRepository;
use App\Service\PythonModerationService;
use Doctrine\ORM\EntityManagerInterface;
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
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PythonModerationService $moderationService,
        private ForumCommentRepository $commentRepository,
        private ForumPostRepository $postRepository
    ) {}

    #[Route('', name: 'admin_moderation_index')]
    public function index(Request $request): Response
    {
        return $this->render('dashboard/moderation.html.twig', [
            'totalPosts' => $this->postRepository->count([]),
            'pendingPosts' => 0,
            'approvedPosts' => $this->postRepository->count([]),
            'rejectedPosts' => 0,
            'pendingPostsList' => [],
            'pendingComments' => 0,
            'approvedComments' => $this->commentRepository->count([]),
            'rejectedComments' => 0,
            'pendingCommentsList' => [],
            'rejectedList' => [],
        ]);
    }

    #[Route('/stats', name: 'admin_moderation_stats')]
    public function stats(): Response
    {
        return $this->json($this->getModerationStats());
    }

    #[Route('/comment/{id}/moderate', name: 'admin_moderation_comment_moderate', methods: ['POST'])]
    public function moderateComment(int $id, Request $request): JsonResponse
    {
        $comment = $this->commentRepository->find($id);
        if (!$comment) {
            return new JsonResponse(['success' => false, 'message' => 'Commentaire non trouve'], 404);
        }

        $comment->setModerationStatus((string) $request->request->get('status', 'approved'));
        $this->entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/post/{id}/moderate', name: 'admin_moderation_post_moderate', methods: ['POST'])]
    public function moderatePost(int $id, Request $request): JsonResponse
    {
        $post = $this->postRepository->find($id);
        if (!$post) {
            return new JsonResponse(['success' => false, 'message' => 'Post non trouve'], 404);
        }

        $post->setModerationStatus((string) $request->request->get('status', 'approved'));
        $this->entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/comment/{id}/reanalyze', name: 'admin_moderation_comment_reanalyze', methods: ['POST'])]
    public function reanalyzeComment(int $id): JsonResponse
    {
        $comment = $this->commentRepository->find($id);
        if (!$comment) {
            return new JsonResponse(['success' => false], 404);
        }

        $analysis = $this->moderationService->analyze($comment->getCommentContent());
        $comment->setModerationStatus($analysis['status']);
        $comment->setModerationScore($analysis['score']);
        $comment->setModerationReason(implode('; ', $analysis['reasons']));
        $this->entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/post/{id}/reanalyze', name: 'admin_moderation_post_reanalyze', methods: ['POST'])]
    public function reanalyzePost(int $id): JsonResponse
    {
        $post = $this->postRepository->find($id);
        if (!$post) {
            return new JsonResponse(['success' => false], 404);
        }

        $analysis = $this->moderationService->analyze($post->getPostContent());
        $post->setModerationStatus($analysis['status']);
        $post->setModerationScore($analysis['score']);
        $post->setModerationReason(implode('; ', $analysis['reasons']));
        $this->entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/bulk-moderate', name: 'admin_moderation_bulk_moderate', methods: ['POST'])]
    public function bulkModerate(Request $request): JsonResponse
    {
        foreach ((array) $request->request->all('comment_ids') as $id) {
            $comment = $this->commentRepository->find($id);
            $comment?->setModerationStatus((string) $request->request->get('status', 'approved'));
        }
        $this->entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    private function getModerationStats(): array
    {
        return [
            'total_comments' => $this->commentRepository->count([]),
            'approved_comments' => $this->commentRepository->count([]),
            'rejected_comments' => 0,
            'pending_comments' => 0,
            'total_posts' => $this->postRepository->count([]),
            'approved_posts' => $this->postRepository->count([]),
            'rejected_posts' => 0,
            'pending_posts' => 0,
            'total_pending' => 0,
            'approval_rate' => 100,
        ];
    }
}
