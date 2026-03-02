<?php

namespace App\Controller;

use App\Entity\FollowedCommunity;
use App\Entity\ForumComment;
use App\Entity\ForumCommunity;
use App\Entity\ForumPost;
use App\Repository\ForumCommunityRepository;
use App\Entity\ForumVote;
use App\Entity\ModerationLog;
use App\Entity\User;
use App\Form\ForumPostType;
use App\Repository\ForumVoteRepository;
use App\Service\ModerationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ForumController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private ModerationService $moderationService;

    public function __construct(EntityManagerInterface $entityManager, ModerationService $moderationService)
    {
        $this->entityManager = $entityManager;
        $this->moderationService = $moderationService;
    }

    #[Route('/forum/new', name: 'app_forum_new')]
    public function newPost(Request $request): Response
    {
        $post = new ForumPost();
        $form = $this->createForm(ForumPostType::class, $post);
        
        return $this->render('forum_new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/forum', name: 'app_forum')]
    public function index(Request $request): Response
    {
        // Récupérer le filtre depuis l'URL
        $filter = (string) $request->query->get('filter', 'populaire');

        // Données des posts depuis la DB - ONLY APPROVED POSTS
        $user = $this->getUser();
        $posts = $this->getPostsFromDB($filter, $request, $user);

        // Récupérer les posts sauvegardés depuis la session
        $session = $request->getSession();
        $savedPostIds = $session->get('saved_posts', []);

        // Communautés populaires depuis la DB - limited for performance
        $communityRepo = $this->entityManager->getRepository(ForumCommunity::class);
        $communities = $communityRepo instanceof ForumCommunityRepository 
            ? $communityRepo->findPopularCommunities(10) 
            : $communityRepo->findAll();
        $popularCommunities = [];
        foreach ($communities as $community) {
            $popularCommunities[] = [
                'name' => $community->getCommunityName(),
                'members' => $community->getCommunityMemberCount() . 'k',
                'color' => '#EFBE54', // TODO: Couleur par communauté
            ];
        }

        // Statistiques
        $stats = [
            'members' => '1,254',
            'online' => '42',
            'posts_today' => '28',
        ];

        // Get followed communities for the user
        $followedCommunities = [];
        $user = $this->getUser();
        $hasFollowedCommunities = false;
        if ($user) {
            $followedCommunities = $this->entityManager->getRepository(FollowedCommunity::class)->findBy(['user' => $user]);
            $hasFollowedCommunities = count($followedCommunities) > 0;
        }

        return $this->render('forum.html.twig', [
            'posts' => $posts,
            'popularCommunities' => $popularCommunities,
            'stats' => $stats,
            'current_filter' => $filter,
            'savedPostIds' => $savedPostIds,
            'followedCommunities' => $followedCommunities,
            'hasFollowedCommunities' => $hasFollowedCommunities,
        ]);
    }

    #[Route('/forum/submit', name: 'app_forum_submit', methods: ['POST'])]
    public function submit(Request $request): Response
    {
        error_log('=== FORUM SUBMIT STARTED ===');
        
        $user = $this->getUser();
        if (!$user) {
            error_log('ERROR: User not logged in');
            $this->addFlash('error', 'Vous devez être connecté pour créer un post.');
            return $this->redirectToRoute('app_forum_new');
        }
        

        $post = new ForumPost();
        $form = $this->createForm(ForumPostType::class, $post);
        $form->handleRequest($request);
        
        error_log('Form submitted: ' . ($form->isSubmitted() ? 'YES' : 'NO'));
        error_log('Form valid: ' . ($form->isValid() ? 'YES' : 'NO'));

        if ($form->isSubmitted() && $form->isValid()) {
            error_log('Form is valid, processing...');
            try {
                $communityName = $form->get('community')->getData();
                
                // Trouver la communauté
                $community = $this->entityManager->getRepository(ForumCommunity::class)->findOneBy(['communityName' => $communityName]);
                if (!$community) {
                    $this->addFlash('error', 'Communauté non trouvée.');
                    return $this->redirectToRoute('app_forum_new');
                }

                // Configurer le post
                $post->setPostAuthor($user instanceof User ? $user : null);
                $post->setPostCommunity($community);
                $post->setPostVoteScore(0);
                $post->setPostCommentCount(0);
                $post->setPostViewCount(0);
                $post->setPostIsPinned(false);
                $post->setPostCreatedAt(new \DateTimeImmutable());
                
                // Apply moderation immediately
                $fullContent = $post->getPostTitle() . ' ' . $post->getPostContent();
                $moderationResult = $this->moderationService->analyze($fullContent);
                $post->setModerationScore($moderationResult['score']);
                $post->setModerationStatus($moderationResult['status']);
                $post->setModerationReason(implode(', ', $moderationResult['reasons']));

                // Handle image upload
                $imageFile = $form->get('image')->getData();
                if ($imageFile) {
                    $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                    
                    // Fallback for transliterator if not available
                    if (function_exists('transliterator_transliterate')) {
                        $safeFilename = transliterator_transliterate('Any-Latin; Latin-ASCII; [^A-Za-z0-9_] remove; Lower()', $originalFilename);
                    } else {
                        // Simple fallback: remove special chars and spaces
                        $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '', str_replace(' ', '_', (string) $originalFilename));
                        $safeFilename = strtolower((string) $safeFilename);
                    }
                    
                    // Ensure we have a valid filename
                    if (empty($safeFilename)) {
                        $safeFilename = 'image';
                    }
                    
                    $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

                    try {
                        $projectDir = $this->getParameter('kernel.project_dir');
                        $imagesDir = is_string($projectDir) ? $projectDir . '/public/images' : '';
                        
                        // Create directory if it doesn't exist
                        if (!is_dir($imagesDir)) {
                            mkdir($imagesDir, 0755, true);
                        }
                        
                        $imageFile->move($imagesDir, $newFilename);
                        $postImageUrl = '/images/' . (string) $newFilename;
                        $post->setPostImageUrl($postImageUrl);
                    } catch (\Exception $e) {
                        error_log('Image upload error: ' . $e->getMessage());
                        $this->addFlash('error', 'Erreur lors du téléversement de l\'image: ' . $e->getMessage());
                        return $this->redirectToRoute('app_forum_new');
                    }
                }

                $this->entityManager->persist($post);
                $this->entityManager->flush();

                // Handle moderation status messages
                $moderationStatus = $post->getModerationStatus();
                
                if ($moderationStatus === 'rejected') {
                    $this->addFlash('sweetalert_rejected', [
                        'type' => 'error',
                        'title' => 'Post rejeté',
                        'text' => 'Votre post a été rejeté car il ne respecte pas nos règles de communauté. Vous pouvez le modifier.',
                    ]);
                } elseif ($moderationStatus === 'pending') {
                    $this->addFlash('sweetalert_pending', [
                        'type' => 'warning',
                        'title' => 'Post en attente',
                        'text' => 'Votre post est en attente de modération. Il sera visible après approbation.',
                    ]);
                } else {
                    $this->addFlash('sweetalert_success', [
                        'type' => 'success',
                        'title' => 'Post créé avec succès !',
                        'text' => 'Votre post est maintenant visible sur le forum.',
                    ]);
                }

                error_log('=== FORUM SUBMIT SUCCESS ===');
                return $this->redirectToRoute('app_forum');
            } catch (\Exception $e) {
                error_log('ERROR creating post: ' . $e->getMessage());
                error_log('Stack trace: ' . $e->getTraceAsString());
                $this->addFlash('error', 'Erreur lors de la création du post: ' . $e->getMessage());
                return $this->render('forum_new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }
        }

        // Form has errors, show them
        if ($form->isSubmitted() && !$form->isValid()) {
            $errors = [];
            /** @var \Symfony\Component\Form\FormError $error */
            foreach ($form->getErrors(true, true) as $error) {
                $errorMessage = $error->getMessage();
                $errors[] = $errorMessage;
                error_log('Form error: ' . $errorMessage);
            }
            error_log('Form validation failed with ' . count($errors) . ' errors');
            
            // Add detailed error flash message
            $this->addFlash('error', 'Le formulaire contient des erreurs. Veuillez vérifier les champs marqués en rouge.');
        } else if (!$form->isSubmitted()) {
            error_log('Form was not submitted - request method: ' . $request->getMethod());
            $this->addFlash('error', 'Le formulaire n\'a pas été soumis correctement.');
        }

        // Form has errors, render the form again with errors
        return $this->render('forum_new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/forum/comment/submit', name: 'app_forum_comment_submit', methods: ['POST'])]
    public function submitComment(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Vous devez être connecté pour commenter.']);
        }

        $postId = $request->request->get('post_id');
        $content = $request->request->get('content');

        if (empty($content)) {
            return $this->json(['success' => false, 'message' => 'Le contenu du commentaire est requis.']);
        }

        $post = $this->entityManager->getRepository(ForumPost::class)->find($postId);
        if (!$post) {
            return $this->json(['success' => false, 'message' => 'Post non trouvé.']);
        }

        // Créer le commentaire
        $comment = new ForumComment();
        $comment->setCommentContent((string) $content);
        $comment->setCommentAuthor($user instanceof User ? $user : null);
        $comment->setCommentPost($post);
        $comment->setCommentVoteScore(0);
        $comment->setCommentCreatedAt(new \DateTimeImmutable());
        
        // Apply moderation immediately
        $moderationResult = $this->moderationService->analyze((string) $content);
        $comment->setModerationScore($moderationResult['score']);
        $comment->setModerationStatus($moderationResult['status']);
        $comment->setModerationReason(implode(', ', $moderationResult['reasons']));

        $this->entityManager->persist($comment);
        
        // Incrémenter le compteur de commentaires du post
        $post->setPostCommentCount(($post->getPostCommentCount() ?? 0) + 1);
        
        $this->entityManager->flush();

        // Get moderation status after subscriber processes it
        $moderationStatus = $comment->getModerationStatus();
        $moderationScore = $comment->getModerationScore();

        // Prepare response based on moderation status
        $response = [
            'success' => true,
            'message' => 'Commentaire ajouté avec succès.',
            'comment_id' => $comment->getId(),
            'moderation_status' => $moderationStatus,
            'moderation_score' => $moderationScore,
        ];

        // Add warning/info messages based on moderation status
        if ($moderationStatus === 'rejected') {
            $response['warning'] = 'Votre commentaire a été rejeté car il ne respecte pas nos règles de communauté. Veuillez être respectueux dans vos commentaires.';
        } elseif ($moderationStatus === 'pending') {
            $response['info'] = 'Votre commentaire est en attente de modération. Il sera visible après approbation par un administrateur.';
        }

        return $this->json($response);
    }

    #[Route('/forum/post/{id}', name: 'app_forum_post')]
    public function showPost(int $id, Request $request): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        
        if (!$post) {
            throw $this->createNotFoundException('Post non trouvé');
        }

        // Check if post is approved (only show approved posts to regular users)
        if ($post->getModerationStatus() !== 'approved') {
            // Allow admin to see all posts
            $user = $this->getUser();
            if (!$user || !$this->isGranted('ROLE_ADMIN')) {
                // For post author, show their own pending/rejected posts
                if (!$user || $post->getPostAuthor() !== $user) {
                    throw $this->createNotFoundException('Post non disponible');
                }
            }
        }

        // Incrémenter le compteur de vues
        $post->setPostViewCount($post->getPostViewCount() + 1);
        $this->entityManager->flush();

        $author = $post->getPostAuthor();
        $community = $post->getPostCommunity();

        // Get saved posts from session
        $session = $request->getSession();
        $savedPostIds = $session->get('saved_posts', []);
        $isSaved = in_array($id, $savedPostIds ?? []);

        $postIdValue = $post->getId();
        if ($postIdValue === null) {
            throw $this->createNotFoundException('Post ID non trouvé');
        }
        $approvedCommentCount = $this->countApprovedComments($postIdValue);
        $postData = [
            'id' => $postIdValue,
            'title' => $post->getPostTitle(),
            'content' => $post->getPostContent(),
            'author' => $author ? ($author->getPrenom() . ' ' . $author->getNom()) : 'Utilisateur',
            'author_id' => $author?->getId(),
            'community' => $community ? $community->getCommunityName() : 'Communauté',
            'time_ago' => $this->timeAgo($post->getPostCreatedAt() ?? new \DateTimeImmutable()),
            'upvotes' => $post->getPostVoteScore(),
            'comments' => $approvedCommentCount,
            'image' => $post->getPostImageUrl(),
            'saved' => $isSaved,
        ];

        // Get comments - ONLY APPROVED COMMENTS
        $comments = $this->getComments($postIdValue);

        return $this->render('forum_post.html.twig', [
            'post' => $postData,
            'comments' => $comments,
        ]);
    }

    #[Route('/forum/post/{id}/ajax', name: 'app_forum_post_ajax')]
    public function getPostAjax(int $id): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        
        if (!$post) {
            return $this->json(['error' => 'Post non trouvé']);
        }

        $author = $post->getPostAuthor();
        $community = $post->getPostCommunity();

        $postIdValue = $post->getId();
        if ($postIdValue === null) {
            return $this->json(['error' => 'Post ID non trouvé']);
        }

        // Get comments - ONLY APPROVED COMMENTS
        $comments = $this->getComments($postIdValue);

        $approvedCommentCount = $this->countApprovedComments($postIdValue);
        return $this->json([
            'post' => [
                'id' => $postIdValue,
                'title' => $post->getPostTitle(),
                'content' => $post->getPostContent(),
                'author' => $author ? ($author->getPrenom() . ' ' . $author->getNom()) : 'Utilisateur',
                'community' => $community ? $community->getCommunityName() : 'Communauté',
                'time_ago' => $this->timeAgo($post->getPostCreatedAt() ?? new \DateTimeImmutable()),
                'upvotes' => $post->getPostVoteScore(),
                'comments' => $approvedCommentCount,
                'image' => $post->getPostImageUrl(),
            ],
            'comments' => $comments,
        ]);
    }

    #[Route('/forum/comments/{postId}', name: 'app_forum_get_comments', methods: ['GET'])]
    public function getCommentsAjax(int $postId): Response
    {
        // Verify post exists
        $post = $this->entityManager->getRepository(ForumPost::class)->find($postId);
        
        if (!$post) {
            return $this->json(['error' => 'Post non trouvé'], 404);
        }

        // Get comments - ONLY APPROVED COMMENTS
        $comments = $this->getComments($postId);

        return $this->json([
            'success' => true,
            'comments' => $comments,
            'count' => count($comments),
        ]);
    }

    #[Route('/forum/post/{id}/edit', name: 'app_forum_post_edit')]
    public function editPost(int $id, Request $request): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        
        if (!$post) {
            throw $this->createNotFoundException('Post non trouvé');
        }

        // Vérifier que l'utilisateur est l'auteur du post
        $user = $this->getUser();
        if (!$user || $post->getPostAuthor() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à modifier ce post.');
        }

        $form = $this->createForm(ForumPostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $communityName = $form->get('community')->getData();
            
            // Mettre à jour la communauté si elle a changé
            if ($communityName && $post->getPostCommunity()) {
                if ($post->getPostCommunity()->getCommunityName() !== $communityName) {
                    $community = $this->entityManager->getRepository(ForumCommunity::class)->findOneBy(['communityName' => $communityName]);
                    if ($community) {
                        $post->setPostCommunity($community);
                    }
                }
            }

            $post->setPostUpdatedAt(new \DateTimeImmutable());

            // Appliquer la modération sur le contenu modifié
            $fullContent = $post->getPostTitle() . ' ' . $post->getPostContent();
            $moderationResult = $this->moderationService->analyze($fullContent);
            
            $post->setModerationScore($moderationResult['score']);
            $post->setModerationStatus($moderationResult['status']);
            $post->setModerationReason(implode(', ', $moderationResult['reasons']));

            $this->entityManager->flush();

            // Handle moderation status messages
            if ($moderationResult['status'] === 'rejected') {
                $this->addFlash('warning', 'Votre modification a été rejetée car elle ne respecte pas nos règles.');
            } elseif ($moderationResult['status'] === 'pending') {
                $this->addFlash('info', 'Votre modification est en attente de modération.');
            } else {
                $this->addFlash('success', 'Post modifié avec succès.');
            }

        return $this->redirectToRoute('app_forum');
        }

        // Get all communities for the dropdown - limited for performance
        $communityRepo = $this->entityManager->getRepository(ForumCommunity::class);
        $communities = $communityRepo instanceof ForumCommunityRepository 
            ? $communityRepo->findAllForDropdown() 
            : $communityRepo->findAll();
        $communityOptions = [];
        foreach ($communities as $community) {
            $communityOptions[] = $community->getCommunityName();
        }

        return $this->render('forum_edit.html.twig', [
            'post' => $post,
            'form' => $form->createView(),
            'communityOptions' => $communityOptions,
        ]);
    }

    #[Route('/forum/post/{id}/update', name: 'app_forum_post_update', methods: ['POST'])]
    public function updatePost(int $id, Request $request): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        
        if (!$post) {
            $this->addFlash('error', 'Post non trouvé.');
            return $this->redirectToRoute('app_forum');
        }

        // Vérifier que l'utilisateur est l'auteur du post
        $user = $this->getUser();
        if (!$user || $post->getPostAuthor() !== $user) {
            $this->addFlash('error', 'Vous n\'êtes pas autorisé à modifier ce post.');
            return $this->redirectToRoute('app_forum');
        }

        $form = $this->createForm(ForumPostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $communityName = $form->get('community')->getData();
            
            // Mettre à jour la communauté si elle a changé
            if ($communityName && $post->getPostCommunity()) {
                if ($post->getPostCommunity()->getCommunityName() !== $communityName) {
                    $community = $this->entityManager->getRepository(ForumCommunity::class)->findOneBy(['communityName' => $communityName]);
                    if ($community) {
                        $post->setPostCommunity($community);
                    }
                }
            }

            $post->setPostUpdatedAt(new \DateTimeImmutable());

            // Appliquer la modération sur le contenu modifié
            $fullContent = $post->getPostTitle() . ' ' . $post->getPostContent();
            $moderationResult = $this->moderationService->analyze($fullContent);
            
            $post->setModerationScore($moderationResult['score']);
            $post->setModerationStatus($moderationResult['status']);
            $post->setModerationReason(implode(', ', $moderationResult['reasons']));

            $this->entityManager->flush();

            // Handle moderation status messages
            if ($moderationResult['status'] === 'rejected') {
                $this->addFlash('warning', 'Votre modification a été rejetée car elle ne respecte pas nos règles.');
            } elseif ($moderationResult['status'] === 'pending') {
                $this->addFlash('info', 'Votre modification est en attente de modération.');
            } else {
                $this->addFlash('success', 'Post modifié avec succès.');
            }

            return $this->redirectToRoute('app_forum');
        }

        // Get all communities for the dropdown - limited for performance
        $communityRepo = $this->entityManager->getRepository(ForumCommunity::class);
        $communities = $communityRepo instanceof ForumCommunityRepository 
            ? $communityRepo->findAllForDropdown() 
            : $communityRepo->findAll();
        $communityOptions = [];
        foreach ($communities as $community) {
            $communityOptions[] = $community->getCommunityName();
        }

        // Form has errors, render the form again with errors
        return $this->render('forum_edit.html.twig', [
            'post' => $post,
            'form' => $form->createView(),
            'communityOptions' => $communityOptions,
        ]);
    }

    #[Route('/forum/post/{id}/delete', name: 'app_forum_post_delete', methods: ['POST'])]
    public function deletePost(int $id): Response
    {
        try {
            $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
            
            if (!$post) {
                return $this->json(['success' => false, 'message' => 'Post non trouvé.']);
            }

            // Vérifier que l'utilisateur est l'auteur du post ou un admin
            $user = $this->getUser();
            if (!$user || ($post->getPostAuthor() !== $user && !$this->isGranted('ROLE_ADMIN'))) {
                return $this->json(['success' => false, 'message' => 'Vous n\'êtes pas autorisé à supprimer ce post.']);
            }

            // Step 1: Delete all moderation logs for comments of this post first
            // (because ModerationLog has FK to ForumComment)
            $comments = $this->entityManager->getRepository(ForumComment::class)->findBy(['commentPost' => $post]);
            foreach ($comments as $comment) {
                $commentLogs = $this->entityManager->getRepository(ModerationLog::class)->findBy(['comment' => $comment]);
                foreach ($commentLogs as $log) {
                    $this->entityManager->remove($log);
                }
            }
            $this->entityManager->flush();

            // Step 2: Delete all moderation logs for the post
            // (because ModerationLog has FK to ForumPost)
            $postLogs = $this->entityManager->getRepository(ModerationLog::class)->findBy(['post' => $post]);
            foreach ($postLogs as $log) {
                $this->entityManager->remove($log);
            }
            $this->entityManager->flush();

            // Step 3: Delete votes (foreign key to post)
            $votes = $this->entityManager->getRepository(ForumVote::class)->findBy(['post' => $post]);
            foreach ($votes as $vote) {
                $this->entityManager->remove($vote);
            }
            $this->entityManager->flush();

            // Step 4: Delete the comments (foreign key to post)
            foreach ($comments as $comment) {
                $this->entityManager->remove($comment);
            }
            $this->entityManager->flush();

            // Step 5: Finally delete the post
            $this->entityManager->remove($post);
            $this->entityManager->flush();

            return $this->json(['success' => true, 'message' => 'Post supprimé avec succès.']);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
        }
    }

    #[Route('/forum/comment/{id}/edit', name: 'app_forum_comment_edit')]
    public function editComment(int $id, Request $request): Response
    {
        // Eagerly load the post relationship to avoid lazy loading issues in template
        $comment = $this->entityManager->getRepository(ForumComment::class)
            ->createQueryBuilder('c')
            ->leftJoin('c.commentPost', 'p')
            ->leftJoin('c.commentAuthor', 'a')
            ->where('c.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
        
        if (!$comment) {
            throw $this->createNotFoundException('Commentaire non trouvé');
        }

        // Vérifier que l'utilisateur est l'auteur du commentaire
        $user = $this->getUser();
        if (!$user || $comment->getCommentAuthor() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à modifier ce commentaire.');
        }

        if ($request->isMethod('POST')) {
            $content = $request->request->get('content');

            if (empty($content)) {
                $this->addFlash('error', 'Le contenu est requis.');
                return $this->redirectToRoute('app_forum_comment_edit', ['id' => $id]);
            }

            $comment->setCommentContent((string) $content);
            $comment->setCommentUpdatedAt(new \DateTimeImmutable());

            $this->entityManager->flush();

            $this->addFlash('success', 'Commentaire modifié avec succès.');
            return $this->redirectToRoute('app_forum_post', ['id' => $comment->getCommentPost()?->getId()]);
        }

        return $this->render('forum_comment_edit.html.twig', [
            'comment' => $comment,
        ]);
    }

    #[Route('/forum/comment/{id}/update', name: 'app_forum_comment_update', methods: ['POST'])]
    public function updateComment(int $id, Request $request): Response
    {
        try {
            $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
            
            if (!$comment) {
                return $this->json(['success' => false, 'message' => 'Commentaire non trouvé.']);
            }

            // Vérifier que l'utilisateur est l'auteur du commentaire
            $user = $this->getUser();
            if (!$user || $comment->getCommentAuthor() !== $user) {
                return $this->json(['success' => false, 'message' => 'Vous n\'êtes pas autorisé à modifier ce commentaire.']);
            }

            $content = $request->request->get('content');

            if (empty($content)) {
                return $this->json(['success' => false, 'message' => 'Le contenu est requis.']);
            }

            // Mettre à jour le commentaire
            $comment->setCommentContent((string) $content);
            $comment->setCommentUpdatedAt(new \DateTimeImmutable());

            // Appliquer la modération sur le contenu modifié
            $moderationResult = $this->moderationService->analyze((string) $content);
            
            $comment->setModerationScore($moderationResult['score']);
            $comment->setModerationStatus($moderationResult['status']);
            $comment->setModerationReason(implode(', ', $moderationResult['reasons']));

            $this->entityManager->flush();

            // Préparer la réponse avec informations de modération
            $response = [
                'success' => true,
                'message' => 'Commentaire modifié avec succès.',
                'redirect' => $this->generateUrl('app_forum_post', ['id' => $comment->getCommentPost()?->getId()]),
                'moderation_status' => $moderationResult['status'],
                'moderation_score' => $moderationResult['score'],
            ];

            // Ajouter des messages d'avertissement/info selon le statut de modération
            if ($moderationResult['status'] === 'rejected') {
                $response['warning'] = 'Votre commentaire a été rejeté car il ne respecte pas nos règles de communauté.';
            } elseif ($moderationResult['status'] === 'pending') {
                $response['info'] = 'Votre commentaire est en attente de modération.';
            }

            return $this->json($response);
        } catch (\Exception $e) {
            // Log the error for debugging
            error_log('Error in updateComment: ' . $e->getMessage());
            return $this->json(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
        }
    }

    #[Route('/forum/comment/{id}/delete', name: 'app_forum_comment_delete', methods: ['POST'])]
    public function deleteComment(int $id): Response
    {
        try {
            $comment = $this->entityManager->getRepository(ForumComment::class)->find($id);
            
            if (!$comment) {
                return $this->json(['success' => false, 'message' => 'Commentaire non trouvé.']);
            }

            // Vérifier que l'utilisateur est l'auteur du commentaire ou un admin
            $user = $this->getUser();
            if (!$user || ($comment->getCommentAuthor() !== $user && !$this->isGranted('ROLE_ADMIN'))) {
                return $this->json(['success' => false, 'message' => 'Vous n\'êtes pas autorisé à supprimer ce commentaire.']);
            }

            $post = $comment->getCommentPost();

            if (!$post) {
                return $this->json(['success' => false, 'message' => 'Post non trouvé.']);
            }

            // Step 1: Delete all moderation logs for this comment first
            $commentLogs = $this->entityManager->getRepository(ModerationLog::class)->findBy(['comment' => $comment]);
            foreach ($commentLogs as $log) {
                $this->entityManager->remove($log);
            }
            $this->entityManager->flush();

            // Step 2: Delete the comment
            $this->entityManager->remove($comment);
            $this->entityManager->flush();

            // Step 3: Update comment count
            $post->setPostCommentCount(($post->getPostCommentCount() ?? 0) - 1);
            $this->entityManager->flush();

            return $this->json(['success' => true, 'message' => 'Commentaire supprimé avec succès.']);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
        }
    }

    #[Route('/forum/save/{id}', name: 'app_forum_save', methods: ['POST'])]
    public function savePost(int $id, Request $request): Response
    {
        $session = $request->getSession();
        $savedPosts = $session->get('saved_posts', []);

        if (in_array($id, $savedPosts ?? [])) {
            // Unsave
            $savedPosts = array_diff($savedPosts ?? [], [$id]);
            $saved = false;
        } else {
            // Save
            $savedPosts[] = $id;
            $saved = true;
        }

        $session->set('saved_posts', $savedPosts);

        return $this->json(['success' => true, 'saved' => $saved]);
    }

    #[Route('/forum/vote/{id}/{type}', name: 'app_forum_vote', methods: ['POST'])]
    public function votePost(int $id, string $type, Request $request, ForumVoteRepository $voteRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Vous devez être connecté pour voter.']);
        }

        if (!in_array($type, ['up', 'down'])) {
            return $this->json(['success' => false, 'message' => 'Type de vote invalide.']);
        }

        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            return $this->json(['success' => false, 'message' => 'Post non trouvé.']);
        }

        // Check if user already voted on this post
        $userEntity = $user instanceof User ? $user : null;
        $existingVote = $voteRepository->findByUserAndPost($userEntity, $post);
        
        $voteType = $type === 'up' ? 1 : -1;

        if ($existingVote) {
            // User already has a vote - clicking ANY vote button removes it (toggle off)
            $this->entityManager->remove($existingVote);
            $existingVote = null;
        } else {
            // No existing vote - add the new vote
            $vote = new ForumVote();
            $vote->setUser($userEntity);
            $vote->setPost($post);
            $vote->setVoteType($voteType);
            $this->entityManager->persist($vote);
            $existingVote = $vote;
        }

        $this->entityManager->flush();

        // Calculate new vote counts explicitly
        $upvotes = $voteRepository->countUpvotes($post);
        $downvotes = $voteRepository->countDownvotes($post);
        
        // Calculate score: upvotes - downvotes, minimum 0
        $newScore = $upvotes - $downvotes;
        $newScore = max(0, $newScore);
        
        $post->setPostVoteScore($newScore);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Vote enregistré.',
            'vote_type' => $type,
            'score' => $post->getPostVoteScore(),
            'upvotes' => $upvotes,
            'downvotes' => $downvotes,
            'user_vote' => $existingVote ? ($existingVote->getVoteType() === 1 ? 'up' : 'down') : null,
        ]);
    }

    #[Route('/forum/votes', name: 'app_forum_user_votes', methods: ['GET'])]
    public function getUserVotes(Request $request, ForumVoteRepository $voteRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Non authentifié.']);
        }

        $postIdsParam = $request->query->get('post_ids');
        
        // Handle both array and comma-separated string formats
        if (is_string($postIdsParam)) {
            $postIds = array_map('intval', explode(',', $postIdsParam));
        } elseif (is_array($postIdsParam)) {
            $postIds = array_map('intval', $postIdsParam);
        } else {
            $postIds = [];
        }
        
        if (empty($postIds) || !is_array($postIds)) {
            return $this->json(['success' => true, 'votes' => []]);
        }

        $userEntity = $user instanceof User ? $user : null;
        $votes = $voteRepository->getUserVotesForPosts($userEntity, $postIds);
        
        // Convert to string format for frontend
        $formattedVotes = [];
        foreach ($votes as $postId => $voteType) {
            $formattedVotes[$postId] = $voteType === 1 ? 'up' : 'down';
        }

        return $this->json([
            'success' => true,
            'votes' => $formattedVotes,
        ]);
    }

    #[Route('/forum/saved', name: 'app_forum_saved')]
    public function savedPosts(Request $request): Response
    {
        $session = $request->getSession();
        $savedPostIds = $session->get('saved_posts', []);

        if (empty($savedPostIds)) {
            $savedPosts = [];
        } else {
            // Optimized: Fetch all posts in one query with eager loading
            $posts = $this->entityManager->getRepository(ForumPost::class)
                ->createQueryBuilder('p')
                ->leftJoin('p.postAuthor', 'a')
                ->leftJoin('p.postCommunity', 'c')
                ->addSelect('a', 'c')
                ->where('p.id IN (:postIds)')
                ->setParameter('postIds', $savedPostIds)
                ->getQuery()
                ->getResult();

            // Batch get comment counts - single query
            $postRepository = $this->entityManager->getRepository(ForumPost::class);
            $commentCounts = $postRepository->getCommentCountsBatch($savedPostIds);

            // Batch get vote counts - single query for all posts
            $voteRepository = $this->entityManager->getRepository(ForumVote::class);
            $voteCounts = $voteRepository->getVoteCountsForPosts($savedPostIds);

            // Get user votes if logged in - single query for all posts
            $user = $this->getUser();
            $userVotes = [];
            if ($user) {
                $userVotes = $voteRepository->getUserVotesForPosts($user instanceof User ? $user : null, $savedPostIds);
            }

            $savedPosts = [];
            foreach ($posts as $post) {
                $postId = $post->getId();
                $author = $post->getPostAuthor();
                $community = $post->getPostCommunity();
                $votes = $voteCounts[$postId] ?? ['upvotes' => 0, 'downvotes' => 0];
                $userVote = isset($userVotes[$postId]) ? ($userVotes[$postId] === 1 ? 'up' : 'down') : null;

                $savedPosts[] = [
                    'id' => $postId,
                    'title' => $post->getPostTitle(),
                    'content' => $post->getPostContent(),
                    'author' => $author ? ($author->getPrenom() . ' ' . $author->getNom()) : 'Utilisateur',
                    'author_id' => $author?->getId(),
                    'author_avatar' => $author ? substr($author->getPrenom() ?? '', 0, 1) . substr($author->getNom() ?? '', 0, 1) : 'U',
                    'community' => $community ? $community->getCommunityName() : 'Communauté',
                    'community_color' => '#EFBE54',
                    'time_ago' => $this->timeAgo($post->getPostCreatedAt() ?? new \DateTimeImmutable()),
                    'upvotes' => $votes['upvotes'],
                    'downvotes' => $votes['downvotes'],
                    'score' => $votes['upvotes'] - $votes['downvotes'],
                    'comments' => $commentCounts[$postId] ?? 0,
                    'image' => $post->getPostImageUrl(),
                    'comments_list' => [], // Only load on demand
                    'user_vote' => $userVote,
                ];
            }
        }

        // Communautés populaires depuis la DB - limited for performance
        $communityRepo = $this->entityManager->getRepository(ForumCommunity::class);
        $communities = $communityRepo instanceof ForumCommunityRepository 
            ? $communityRepo->findPopularCommunities(10) 
            : $communityRepo->findAll();
        $popularCommunities = [];
        foreach ($communities as $community) {
            $popularCommunities[] = [
                'name' => $community->getCommunityName(),
                'members' => $community->getCommunityMemberCount() . 'k',
                'color' => '#EFBE54',
            ];
        }

        // Get followed communities for the user
        $followedCommunities = [];
        $user = $this->getUser();
        if ($user) {
            $followedCommunities = $this->entityManager->getRepository(FollowedCommunity::class)->findBy(['user' => $user]);
        }

        return $this->render('forum_saved.html.twig', [
            'savedPosts' => $savedPosts,
            'savedPostIds' => $savedPostIds,
            'popularCommunities' => $popularCommunities,
            'followedCommunities' => $followedCommunities,
        ]);
    }

    #[Route('/forum/join/{community}', name: 'app_forum_join', methods: ['POST'])]
    public function joinCommunity(string $community, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Vous devez être connecté pour suivre une communauté.']);
        }

        // Find the community by name
        $communityEntity = $this->entityManager->getRepository(ForumCommunity::class)
            ->findOneBy(['communityName' => $community]);

        if (!$communityEntity) {
            return $this->json(['success' => false, 'message' => 'Communauté non trouvée.']);
        }

        // Check if user already follows this community
        $followedCommunity = $this->entityManager->getRepository(FollowedCommunity::class)
            ->findOneBy(['user' => $user, 'community' => $communityEntity]);

        if ($followedCommunity) {
            // Unfollow - remove the relationship
            $this->entityManager->remove($followedCommunity);
            $this->entityManager->flush();
            
            return $this->json([
                'success' => true,
                'followed' => false,
                'message' => 'Vous ne suivez plus cette communauté.'
            ]);
        } else {
            // Follow - create new relationship
            $followedCommunity = new FollowedCommunity();
            $followedCommunity->setUser($user instanceof User ? $user : null);
            $followedCommunity->setCommunity($communityEntity);
            $followedCommunity->setFollowedAt(new \DateTimeImmutable());
            
            $this->entityManager->persist($followedCommunity);
            $this->entityManager->flush();
            
            return $this->json([
                'success' => true,
                'followed' => true,
                'message' => 'Vous suivez maintenant cette communauté.'
            ]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getPostsFromDB(string $filter, Request $request, ?\Symfony\Component\Security\Core\User\UserInterface $user = null): array
    {
        $postRepository = $this->entityManager->getRepository(ForumPost::class);
        $voteRepository = $this->entityManager->getRepository(ForumVote::class);

        // Get posts based on filter - using optimized repository methods
        $postsData = [];
        
        if ($filter === 'suivi' && $user) {
            // Get followed communities
            $followedCommunities = $this->entityManager->getRepository(FollowedCommunity::class)
                ->findBy(['user' => $user]);
            
            $communityIds = [];
            foreach ($followedCommunities as $fc) {
                $communityIds[] = $fc->getCommunity()?->getId();
            }
            
            if (empty($communityIds)) {
                return [];
            }
            
            $postsData = $postRepository->findApprovedPostsByCommunities($communityIds);
        } else {
            $postsData = $postRepository->findApprovedPostsWithCounts(null, null, $filter);
        }

        if (empty($postsData)) {
            return [];
        }

        // Extract post IDs for batch queries
        $postIds = array_map(fn($data) => $data['post']->getId(), $postsData);

        // Batch get vote counts - single query for all posts
        $voteCounts = $voteRepository->getVoteCountsForPosts($postIds);
        
        // Get user votes if logged in - single query for all posts
        $userVotes = [];
        $user = $this->getUser();
        if ($user) {
            $userVotes = $voteRepository->getUserVotesForPosts($user instanceof User ? $user : null, $postIds);
        }

        // Format posts - now using pre-fetched data
        $formattedPosts = [];
        foreach ($postsData as $data) {
            $post = $data['post'];
            $postId = $post->getId();
            $votes = $voteCounts[$postId] ?? ['upvotes' => 0, 'downvotes' => 0];
            $userVote = isset($userVotes[$postId]) ? ($userVotes[$postId] === 1 ? 'up' : 'down') : null;
            
            $formattedPosts[] = [
                'id' => $postId,
                'title' => $post->getPostTitle(),
                'author' => $data['author_name'],
                'author_id' => $data['author_id'],
                'author_avatar' => $data['author_avatar'],
                'community' => $data['community_name'],
                'community_color' => $data['community_color'],
                'time_ago' => $this->timeAgo($post->getPostCreatedAt() ?? new \DateTimeImmutable()),
                'upvotes' => $votes['upvotes'],
                'downvotes' => $votes['downvotes'],
                'score' => $votes['upvotes'] - $votes['downvotes'],
                'comments' => $data['comment_count'],
                'content' => $post->getPostContent(),
                'image' => $post->getPostImageUrl(),
                'user_vote' => $userVote,
                'saved' => false,
                'comments_list' => [], // Only load on demand
            ];
        }

        // Sort in memory if needed (for popular filter)
        if ($filter === 'populaire') {
            usort($formattedPosts, fn($a, $b) => $b['upvotes'] <=> $a['upvotes']);
        }

        return $formattedPosts;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getComments(int $postId): array
    {
        // ONLY APPROVED COMMENTS
        $comments = $this->entityManager->getRepository(ForumComment::class)
            ->createQueryBuilder('c')
            ->leftJoin('c.commentAuthor', 'a')
            ->where('c.commentPost = :postId')
            ->andWhere('c.moderationStatus = :approved')
            ->setParameter('postId', $postId)
            ->setParameter('approved', 'approved')
            ->orderBy('c.commentCreatedAt', 'DESC')
            ->getQuery()
            ->getResult();

        $formattedComments = [];
        foreach ($comments as $comment) {
            $author = $comment->getCommentAuthor();
            $formattedComments[] = [
                'id' => $comment->getId(),
                'content' => $comment->getCommentContent(),
                'author' => $author ? ($author->getPrenom() . ' ' . $author->getNom()) : 'Utilisateur',
                'author_id' => $author?->getId(),
                'author_avatar' => $author ? substr($author->getPrenom() ?? '', 0, 1) . substr($author->getNom() ?? '', 0, 1) : 'U',
                'time_ago' => $this->timeAgo($comment->getCommentCreatedAt() ?? new \DateTimeImmutable()),
                'upvotes' => $comment->getCommentVoteScore(),
            ];
        }

        return $formattedComments;
    }

    private function countApprovedComments(int $postId): int
    {
        $result = $this->entityManager->getRepository(ForumComment::class)
            ->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.commentPost = :postId')
            ->andWhere('c.moderationStatus = :approved')
            ->setParameter('postId', $postId)
            ->setParameter('approved', 'approved')
            ->getQuery()
            ->getSingleScalarResult();

        return is_int($result) ? $result : 0;
    }

    private function timeAgo(\DateTimeImmutable $date): string
    {
        $now = new \DateTimeImmutable();
        $interval = $now->diff($date);

        if ($interval->y > 0) {
            return 'il y a ' . $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
        }
        if ($interval->m > 0) {
            return 'il y a ' . $interval->m . ' mois';
        }
        if ($interval->d > 0) {
            return 'il y a ' . $interval->d . ' jour' . ($interval->d > 1 ? 's' : '');
        }
        if ($interval->h > 0) {
            return 'il y a ' . $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
        }
        if ($interval->i > 0) {
            return 'il y a ' . $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
        }
        return 'à l\'instant';
    }
}
