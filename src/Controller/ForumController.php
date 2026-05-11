<?php

namespace App\Controller;

use App\Entity\ForumComment;
use App\Entity\ForumCommunity;
use App\Entity\ForumPost;
use App\Entity\PostReport;
use App\Entity\User;
use App\Form\ForumPostType;
use App\Service\PythonModerationService;
use App\Service\ReactionService;
use App\Service\TranslationService;
use App\Service\ViewTrackingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ForumController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private PythonModerationService $moderationService,
        private ReactionService $reactionService,
        private ViewTrackingService $viewTrackingService,
        private TranslationService $translationService
    ) {}

    #[Route('/forum/new', name: 'app_forum_new')]
    public function newPost(Request $request): Response
    {
        $post = new ForumPost();
        $categoryId = $request->query->getInt('category', 0);
        if ($categoryId > 0) {
            $post->setPostCommunity($this->entityManager->getRepository(ForumCommunity::class)->find($categoryId));
        }

        $form = $this->createForm(ForumPostType::class, $post);

        return $this->render('forum_new.html.twig', [
            'form' => $form->createView(),
            'category' => $post->getPostCommunity(),
        ]);
    }

    #[Route('/forum', name: 'app_forum')]
    public function index(): Response
    {
        $communities = $this->entityManager->getRepository(ForumCommunity::class)->findBy([], ['name' => 'ASC']);

        return $this->render('forum/categories.html.twig', [
            'categories' => array_map(fn (ForumCommunity $community) => $this->formatCategory($community), $communities),
            'stats' => [
                'members' => (string) count($this->entityManager->getRepository(User::class)->findAll()),
                'online' => '0',
                'posts_today' => (string) $this->entityManager->getRepository(ForumPost::class)->count([]),
            ],
        ]);
    }

    #[Route('/forum/category/{id}', name: 'app_forum_category')]
    public function postsByCategory(int $id, Request $request): Response
    {
        $category = $this->entityManager->getRepository(ForumCommunity::class)->find($id);
        if (!$category instanceof ForumCommunity) {
            throw $this->createNotFoundException('Categorie non trouvee');
        }

        $search = trim((string) $request->query->get('q', ''));
        $sort = (string) $request->query->get('sort', 'recent');
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 5;

        $qb = $this->entityManager->getRepository(ForumPost::class)->createQueryBuilder('p')
            ->andWhere('p.postCommunity = :category')
            ->setParameter('category', $category);

        if ($search !== '') {
            $qb->andWhere('p.postTitre LIKE :search OR p.postContenu LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        if ($sort === 'az') {
            $qb->orderBy('p.postTitre', 'ASC');
        } else {
            $qb->orderBy('p.dateCreation', 'DESC');
        }

        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(p.postId)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();
        $posts = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->render('forum/posts.html.twig', [
            'category' => $this->formatCategory($category),
            'posts' => array_map(fn (ForumPost $post) => $this->formatPost($post, $request), $posts),
            'search' => $search,
            'sort' => $sort,
            'page' => $page,
            'totalPages' => max(1, (int) ceil($total / $limit)),
            'total' => $total,
        ]);
    }

    #[Route('/forum/submit', name: 'app_forum_submit', methods: ['POST'])]
    public function submit(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            $this->addFlash('error', 'Vous devez etre connecte pour creer un post.');
            return $this->redirectToRoute('app_forum_new');
        }

        $post = new ForumPost();
        $form = $this->createForm(ForumPostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $this->entityManager->getRepository(ForumPost::class)->findOneBy([
                'postAuthor' => $user,
                'postTitre' => $post->getPostTitle(),
            ]);
            if ($duplicate instanceof ForumPost) {
                $this->addFlash('error', 'Vous avez deja publie un post avec ce titre.');
                return $this->render('forum_new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $duplicateContent = $this->entityManager->getRepository(ForumPost::class)->findOneBy([
                'postAuthor' => $user,
                'postContenu' => $post->getPostContent(),
            ]);
            if ($duplicateContent instanceof ForumPost) {
                $this->addFlash('error', 'Vous avez deja publie un post avec ce contenu.');
                return $this->render('forum_new.html.twig', [
                    'form' => $form->createView(),
                    'category' => $post->getPostCommunity(),
                ]);
            }

            $moderation = $this->moderationService->analyze($post->getPostTitle() . ' ' . $post->getPostContent());
            if ($moderation['status'] === 'rejected') {
                $this->addFlash('error', 'Desole, votre message contient des propos inappropries.');
                return $this->render('forum_new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $post->setPostAuthor($user);
            $post->setPostCreatedAt(new \DateTime());
            $post->setModerationStatus($moderation['status']);
            $post->setModerationScore($moderation['score']);
            $post->setModerationReason(implode(', ', $moderation['reasons']));

            $this->handlePostImage($post, $form->get('image')->getData());

            $this->entityManager->persist($post);
            $this->entityManager->flush();
            $this->addFlash('success', 'Post cree avec succes.');

            return $post->getPostCommunity()
                ? $this->redirectToRoute('app_forum_category', ['id' => $post->getPostCommunity()->getId()])
                : $this->redirectToRoute('app_forum');
        }

        return $this->render('forum_new.html.twig', [
            'form' => $form->createView(),
            'category' => $post->getPostCommunity(),
        ]);
    }

    #[Route('/forum/comment/submit', name: 'app_forum_comment_submit', methods: ['POST'])]
    public function submitComment(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['success' => false, 'message' => 'Vous devez etre connecte pour commenter.']);
        }

        $post = $this->entityManager->getRepository(ForumPost::class)->find($request->request->get('post_id'));
        $content = trim((string) $request->request->get('content'));

        if (!$post || strlen($content) < 3 || strlen($content) > 1000) {
            return $this->json(['success' => false, 'message' => 'Post ou contenu invalide.']);
        }

        $moderation = $this->moderationService->analyze($content);
        if ($moderation['status'] === 'rejected') {
            return $this->json(['success' => false, 'message' => 'Ce commentaire a ete rejete par la moderation.']);
        }

        $comment = (new ForumComment())
            ->setCommentContent($content)
            ->setCommentAuthor($user)
            ->setCommentPost($post);

        $this->entityManager->persist($comment);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Commentaire ajoute.',
            'comment_id' => $comment->getId(),
            'moderation_status' => $moderation['status'],
            'moderation_score' => $moderation['score'],
        ]);
    }

    #[Route('/forum/post/{id}', name: 'app_forum_post')]
    public function showPost(int $id, Request $request): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            throw $this->createNotFoundException('Post non trouve');
        }

        $user = $this->getUser();
        $this->viewTrackingService->recordView($post, $user instanceof User ? $user : null);

        return $this->render('forum_post.html.twig', [
            'post' => $this->formatPost($post, $request),
            'comments' => $this->getComments($id),
        ]);
    }

    #[Route('/forum/post/{id}/ajax', name: 'app_forum_post_ajax')]
    public function getPostAjax(int $id, Request $request): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            return $this->json(['error' => 'Post non trouve']);
        }

        return $this->json([
            'post' => $this->formatPost($post, $request),
            'comments' => $this->getComments($id),
        ]);
    }

    #[Route('/forum/post/{id}/edit', name: 'app_forum_post_edit')]
    public function editPost(int $id, Request $request): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        $user = $this->getUser();
        if (!$post || (!$this->isGranted('ROLE_ADMIN') && (!$user instanceof User || $post->getPostAuthor()?->getId() !== $user->getId()))) {
            throw $this->createAccessDeniedException();
        }

        $originalTitle = (string) $post->getPostTitle();
        $originalContent = (string) $post->getPostContent();
        $form = $this->createForm(ForumPostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($originalTitle === (string) $post->getPostTitle() && $originalContent === (string) $post->getPostContent() && !$form->get('image')->getData()) {
                $this->addFlash('warning', 'Aucun changement detecte.');
                return $this->redirectToRoute('app_forum_post', ['id' => $post->getId()]);
            }

            if ($originalTitle !== (string) $post->getPostTitle() || $originalContent !== (string) $post->getPostContent()) {
                $moderation = $this->moderationService->analyze($post->getPostTitle() . ' ' . $post->getPostContent());
                if ($moderation['status'] === 'rejected') {
                    $this->addFlash('error', 'Desole, votre message contient des propos inappropries.');
                    return $this->render('forum_edit.html.twig', [
                        'form' => $form->createView(),
                        'post' => $post,
                    ]);
                }

                $post->setModerationStatus($moderation['status']);
                $post->setModerationScore($moderation['score']);
                $post->setModerationReason(implode(', ', $moderation['reasons']));
            }

            $this->handlePostImage($post, $form->get('image')->getData());
            $this->entityManager->flush();
            return $this->redirectToRoute('app_forum_post', ['id' => $post->getId()]);
        }

        return $this->render('forum_edit.html.twig', [
            'form' => $form->createView(),
            'post' => $post,
        ]);
    }

    #[Route('/forum/post/{id}/delete', name: 'app_forum_post_delete', methods: ['POST'])]
    public function deletePost(int $id, Request $request): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        $user = $this->getUser();
        if ($post && ($this->isGranted('ROLE_ADMIN') || ($user instanceof User && $post->getPostAuthor()?->getId() === $user->getId()))) {
            $this->entityManager->remove($post);
            $this->entityManager->flush();
            return $this->json(['success' => true, 'message' => 'Post supprime.']);
        }

        return $this->json(['success' => false, 'message' => 'Suppression refusee.'], Response::HTTP_FORBIDDEN);
    }

    #[Route('/forum/comment/{id}/edit', name: 'app_forum_comment_edit')]
    public function editComment(int $id, Request $request): Response
    {
        $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
        if (!$comment) {
            throw $this->createNotFoundException('Commentaire non trouve');
        }
        $user = $this->getUser();
        if (!$this->isGranted('ROLE_ADMIN') && (!$user instanceof User || $comment->getAuthorId() !== (string) $user->getId())) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $comment->setCommentContent((string) $request->request->get('content'));
            $this->entityManager->flush();
            return $this->redirectToRoute('app_forum_post', ['id' => $comment->getCommentPost()?->getId()]);
        }

        return $this->render('forum_comment_edit.html.twig', [
            'comment' => $comment,
        ]);
    }

    #[Route('/forum/comment/{id}/update', name: 'app_forum_comment_update', methods: ['POST'])]
    public function updateComment(int $id, Request $request): Response
    {
        $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
        if (!$comment) {
            return $this->json(['success' => false, 'message' => 'Commentaire non trouve.']);
        }
        $user = $this->getUser();
        if (!$this->isGranted('ROLE_ADMIN') && (!$user instanceof User || $comment->getAuthorId() !== (string) $user->getId())) {
            return $this->json(['success' => false, 'message' => 'Modification refusee.'], Response::HTTP_FORBIDDEN);
        }

        $content = trim((string) $request->request->get('content'));
        if (strlen($content) < 3 || strlen($content) > 1000) {
            return $this->json(['success' => false, 'message' => 'Le commentaire doit contenir entre 3 et 1000 caracteres.']);
        }
        $comment->setCommentContent($content);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Commentaire modifie.',
            'redirect' => $this->generateUrl('app_forum_post', ['id' => $comment->getCommentPost()?->getId()]),
        ]);
    }

    #[Route('/forum/comment/{id}/delete', name: 'app_forum_comment_delete', methods: ['POST'])]
    public function deleteComment(int $id): Response
    {
        $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
        $user = $this->getUser();
        if ($comment && ($this->isGranted('ROLE_ADMIN') || ($user instanceof User && $comment->getAuthorId() === (string) $user->getId()))) {
            $this->entityManager->remove($comment);
            $this->entityManager->flush();
            return $this->json(['success' => true, 'message' => 'Commentaire supprime.']);
        }

        return $this->json(['success' => false, 'message' => 'Suppression refusee.'], Response::HTTP_FORBIDDEN);
    }

    #[Route('/forum/save/{id}', name: 'app_forum_save', methods: ['POST'])]
    public function savePost(int $id, Request $request): Response
    {
        $saved = $request->getSession()->get('saved_posts', []);
        if (in_array($id, $saved, true)) {
            $saved = array_values(array_diff($saved, [$id]));
            $isSaved = false;
        } else {
            $saved[] = $id;
            $isSaved = true;
        }
        $request->getSession()->set('saved_posts', $saved);

        return $this->json(['success' => true, 'saved' => $isSaved]);
    }

    #[Route('/forum/vote/{id}/{type}', name: 'app_forum_vote', methods: ['POST'])]
    public function votePost(int $id, string $type): Response
    {
        $user = $this->getUser();
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$user instanceof User || !$post || !in_array($type, ['up', 'down'], true)) {
            return $this->json(['success' => false, 'message' => 'Vote invalide.']);
        }

        $reactionType = $type === 'up' ? 'LIKE' : 'DISLIKE';
        $result = $this->reactionService->toggle($post, $user, $reactionType);

        return $this->json([
            'success' => true,
            'message' => 'Vote enregistre.',
            'score' => $result['score'],
            'upvotes' => $result['likes'],
            'downvotes' => $result['dislikes'],
            'user_vote' => $result['user_vote'],
        ]);
    }

    #[Route('/forum/votes', name: 'app_forum_user_votes', methods: ['GET'])]
    public function getUserVotes(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['success' => true, 'votes' => []]);
        }

        $votes = [];
        $reactions = $this->entityManager->getRepository(\App\Entity\PostReaction::class)->findBy(['userId' => $user->getId()]);
        foreach ($reactions as $reaction) {
            $votes[$reaction->getPostId()] = $reaction->getReactionType() === 'LIKE' ? 'up' : 'down';
        }

        return $this->json(['success' => true, 'votes' => $votes]);
    }

    #[Route('/forum/post/{id}/report', name: 'app_forum_report', methods: ['POST'])]
    public function reportPost(int $id, Request $request): Response
    {
        $user = $this->getUser();
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$user instanceof User || !$post) {
            return $this->json(['success' => false, 'message' => 'Signalement invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $reason = trim((string) $request->request->get('reason'));
        $details = trim((string) $request->request->get('details'));
        $allowedReasons = ['Spam', 'Toxic', 'Violence', 'Illegal', 'Offensive', 'Other'];

        if (!in_array($reason, $allowedReasons, true) || ($reason === 'Other' && $details === '')) {
            return $this->json(['success' => false, 'message' => 'Veuillez choisir une raison valide.']);
        }

        $existingReport = $this->entityManager->getRepository(PostReport::class)->findOneBy([
            'postId' => $post->getId(),
            'userId' => $user->getId(),
        ]);

        if ($existingReport instanceof PostReport) {
            return $this->json(['success' => false, 'message' => 'Vous avez deja signale ce post.']);
        }

        $report = (new PostReport())
            ->setPostId((int) $post->getId())
            ->setUserId((int) $user->getId())
            ->setReason($reason)
            ->setDetails($details !== '' ? $details : null)
            ->setStatus('PENDING');

        $post->setReportCount(($post->getReportCount() ?? 0) + 1);

        $this->entityManager->persist($report);
        $this->entityManager->flush();

        return $this->json(['success' => true, 'message' => 'Signalement envoye.']);
    }

    #[Route('/forum/post/{id}/translate', name: 'app_forum_translate', methods: ['GET'])]
    public function translatePost(int $id): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            return $this->json(['success' => false, 'message' => 'Post non trouve.'], Response::HTTP_NOT_FOUND);
        }

        $comments = $this->getComments($id);

        return $this->json([
            'success' => true,
            'title' => $this->translationService->translateToArabic($post->getPostTitle() ?? ''),
            'content' => $this->translationService->translateToArabic($post->getPostContent() ?? ''),
            'comments' => array_map(fn (array $comment) => [
                'id' => $comment['id'],
                'content' => $this->translationService->translateToArabic($comment['content']),
            ], $comments),
        ]);
    }

    #[Route('/forum/saved', name: 'app_forum_saved')]
    public function savedPosts(Request $request): Response
    {
        $savedPosts = [];
        foreach ($request->getSession()->get('saved_posts', []) as $postId) {
            $post = $this->entityManager->getRepository(ForumPost::class)->find($postId);
            if ($post) {
                $savedPosts[] = $this->formatPost($post, $request);
            }
        }

        return $this->render('forum_saved.html.twig', [
            'savedPosts' => $savedPosts,
        ]);
    }

    #[Route('/forum/join/{community}', name: 'app_forum_join', methods: ['POST'])]
    public function joinCommunity(string $community): Response
    {
        return $this->json([
            'success' => true,
            'followed' => false,
            'message' => 'Le suivi des communautes n est pas stocke dans esprit_museum.',
        ]);
    }

    private function getPostsFromDB(string $filter, Request $request): array
    {
        $posts = $this->entityManager->getRepository(ForumPost::class)->findAll();
        $formatted = array_map(fn (ForumPost $post) => $this->formatPost($post, $request), $posts);

        if ($filter === 'recent') {
            usort($formatted, fn ($a, $b) => $b['id'] <=> $a['id']);
        } else {
            usort($formatted, fn ($a, $b) => $b['upvotes'] <=> $a['upvotes']);
        }

        return $formatted;
    }

    private function formatCategory(ForumCommunity $category): array
    {
        return [
            'id' => $category->getId(),
            'name' => $category->getName() ?? 'General',
            'description' => $category->getDescription() ?: 'Discussions autour de l art, de la culture et des musees.',
            'icon' => $category->getIcon() ?: '🎨',
            'post_count' => $category->getPosts()->count(),
        ];
    }

    private function handlePostImage(ForumPost $post, mixed $imageFile): void
    {
        if (!$imageFile instanceof UploadedFile) {
            return;
        }

        $uploadDirectory = $this->getParameter('kernel.project_dir') . '/public/images/posts';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException(sprintf('Impossible de creer le dossier: %s', $uploadDirectory));
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $filename = strtolower(trim($safeName, '-')) . '-' . uniqid('', true) . '.' . ($imageFile->guessExtension() ?: 'bin');
        $imageFile->move($uploadDirectory, $filename);
        $post->setPostImageUrl('/images/posts/' . $filename);
    }

    private function getComments(int $postId): array
    {
        $comments = $this->entityManager->getRepository(ForumComment::class)
            ->createQueryBuilder('c')
            ->where('c.post = :post')
            ->setParameter('post', $this->entityManager->getRepository(ForumPost::class)->find($postId))
            ->orderBy('c.dateCreation', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(function (ForumComment $comment): array {
            $author = ctype_digit((string) $comment->getAuthorId())
                ? $this->entityManager->getRepository(User::class)->find((int) $comment->getAuthorId())
                : null;

            return [
                'id' => $comment->getId(),
                'content' => $comment->getCommentContent(),
                'author' => $author instanceof User
                    ? trim(($author->getPrenom() ?? '') . ' ' . ($author->getNom() ?? ''))
                    : 'Utilisateur #' . $comment->getAuthorId(),
                'author_id' => $comment->getAuthorId(),
                'author_avatar' => $author instanceof User ? strtoupper(substr($author->getPrenom() ?: 'U', 0, 1)) : 'U',
                'time_ago' => $this->timeAgo($comment->getCommentCreatedAt()),
                'upvotes' => 0,
            ];
        }, $comments);
    }

    private function formatPost(ForumPost $post, Request $request): array
    {
        $author = $post->getPostAuthor();
        $saved = $request->getSession()->get('saved_posts', []);
        $user = $this->getUser();
        $reaction = $this->reactionService->getUserReaction($post, $user instanceof User ? $user : null);

        return [
            'id' => $post->getId(),
            'title' => $post->getPostTitle(),
            'content' => $post->getPostContent(),
            'author' => $author ? trim(($author->getPrenom() ?? '') . ' ' . ($author->getNom() ?? '')) : 'Utilisateur',
            'author_id' => $author?->getId(),
            'author_avatar' => $author ? strtoupper(substr($author->getPrenom() ?: 'U', 0, 1)) : 'U',
            'community' => $post->getPostCommunity()?->getCommunityName() ?? 'Communaute',
            'community_color' => '#EFBE54',
            'time_ago' => $this->timeAgo($post->getPostCreatedAt()),
            'created_at' => $post->getPostCreatedAt(),
            'views' => $post->getViews(),
            'upvotes' => $post->getLikes(),
            'downvotes' => $post->getDislikes(),
            'score' => $post->getPostVoteScore(),
            'comments' => $post->getPostCommentCount(),
            'image' => $post->getPostImageUrl(),
            'saved' => in_array($post->getId(), $saved, true),
            'user_vote' => $reaction === 'LIKE' ? 'up' : ($reaction === 'DISLIKE' ? 'down' : null),
            'report_count' => $post->getReportCount(),
            'comments_list' => $this->getComments($post->getId()),
        ];
    }

    private function timeAgo(?\DateTimeInterface $date): string
    {
        if (!$date) {
            return 'a l instant';
        }

        $interval = (new \DateTimeImmutable())->diff(\DateTimeImmutable::createFromInterface($date));
        if ($interval->d > 0) {
            return 'il y a ' . $interval->d . ' jour' . ($interval->d > 1 ? 's' : '');
        }
        if ($interval->h > 0) {
            return 'il y a ' . $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
        }
        if ($interval->i > 0) {
            return 'il y a ' . $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
        }

        return 'a l instant';
    }
}
