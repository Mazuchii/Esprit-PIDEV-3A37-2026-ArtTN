<?php
// src/Controller/ForumController.php

namespace App\Controller;

use App\Entity\FollowedCommunity;
use App\Entity\ForumComment;
use App\Entity\ForumCommunity;
use App\Entity\ForumPost;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ForumController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }
    #[Route('/forum', name: 'app_forum')]
    public function index(Request $request): Response
    {
        // Récupérer le filtre depuis l'URL
        $filter = $request->query->get('filter', 'populaire');

        // Données des posts depuis la DB
        $posts = $this->getPostsFromDB($filter, $request);

        // Récupérer les posts sauvegardés depuis la session
        $session = $request->getSession();
        $savedPostIds = $session->get('saved_posts', []);

        // Communautés populaires depuis la DB
        $communities = $this->entityManager->getRepository(ForumCommunity::class)->findAll();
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

        return $this->render('forum.html.twig', [
            'posts' => $posts,
            'popularCommunities' => $popularCommunities,
            'stats' => $stats,
            'current_filter' => $filter,
            'savedPostIds' => $savedPostIds,
        ]);
    }

    #[Route('/forum/nouveau', name: 'app_forum_new')]
    public function new(): Response
    {
        return $this->render('forum_new.html.twig');
    }

    #[Route('/forum/post/{id}', name: 'app_forum_post')]
    public function post(int $id, Request $request): Response
    {
        $postEntity = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$postEntity) {
            throw $this->createNotFoundException('Post non trouvé');
        }

        // Incrémenter le compteur de vues
        $postEntity->setPostViewCount($postEntity->getPostViewCount() + 1);
        $this->entityManager->flush();

        // Vérifier si le post est sauvegardé
        $session = $request->getSession();
        $savedPostIds = $session->get('saved_posts', []);
        $isSaved = in_array($id, $savedPostIds);

        $post = [
            'id' => $postEntity->getId(),
            'title' => $postEntity->getPostTitle(),
            'author' => 'Utilisateur', // TODO: Système d'utilisateurs
            'author_avatar' => 'U',
            'community' => $postEntity->getPostCommunity() ? $postEntity->getPostCommunity()->getCommunityName() : 'Communauté',
            'community_color' => '#EFBE54', // TODO: Couleur par communauté
            'time_ago' => $this->timeAgo($postEntity->getPostCreatedAt()),
            'upvotes' => $postEntity->getPostVoteScore(),
            'downvotes' => 0, // TODO: Système de votes
            'comments' => $postEntity->getPostCommentCount(),
            'content' => $postEntity->getPostContent(),
            'image' => $postEntity->getPostImageUrl(),
            'user_vote' => null,
            'saved' => $isSaved,
        ];

        $comments = $this->getComments($id);

        return $this->render('forum_post.html.twig', [
            'post' => $post,
            'comments' => $comments,
        ]);
    }

    #[Route('/forum/vote/{id}/{type}', name: 'app_forum_vote')]
    public function vote(int $id, string $type): Response
    {
        // Simuler un vote (plus tard en base de données)
        return $this->json([
            'success' => true,
            'message' => 'Vote enregistré',
            'post_id' => $id,
            'vote_type' => $type,
        ]);
    }

    #[Route('/forum/join/{community}', name: 'app_forum_join')]
    public function join(Request $request, string $community): Response
    {
        $session = $request->getSession();
        $userIdentifier = $session->getId(); // Use session ID as user identifier for now

        // Find the community
        $communityEntity = $this->entityManager->getRepository(ForumCommunity::class)->findOneBy(['communityName' => $community]);
        if (!$communityEntity) {
            return $this->json([
                'success' => false,
                'message' => 'Communauté non trouvée',
            ]);
        }

        // Check if already following
        $existingFollow = $this->entityManager->getRepository(FollowedCommunity::class)->findOneBy([
            'userIdentifier' => $userIdentifier,
            'community' => $communityEntity
        ]);

        if ($existingFollow) {
            // Unfollow
            $this->entityManager->remove($existingFollow);
            $followed = false;
            $message = 'Vous avez quitté la communauté ' . $community;
        } else {
            // Follow
            $followedCommunity = new FollowedCommunity();
            $followedCommunity->setUserIdentifier($userIdentifier);
            $followedCommunity->setCommunity($communityEntity);
            $followedCommunity->setFollowedAt(new \DateTimeImmutable());

            $this->entityManager->persist($followedCommunity);
            $followed = true;
            $message = 'Vous avez rejoint la communauté ' . $community;
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'followed' => $followed,
            'message' => $message,
            'community' => $community,
        ]);
    }

    #[Route('/forum/save/{id}', name: 'app_forum_save')]
    public function save(int $id, Request $request): Response
    {
        $session = $request->getSession();
        $savedPosts = $session->get('saved_posts', []);

        if (in_array($id, $savedPosts)) {
            // Remove from saved
            $savedPosts = array_diff($savedPosts, [$id]);
            $saved = false;
        } else {
            // Add to saved
            $savedPosts[] = $id;
            $saved = true;
        }

        $session->set('saved_posts', $savedPosts);

        return $this->json([
            'success' => true,
            'saved' => $saved,
            'post_id' => $id,
        ]);
    }

    #[Route('/forum/submit', name: 'app_forum_submit', methods: ['POST'])]
    public function submit(Request $request): Response
    {
        try {
            $title = trim($request->request->get('title', ''));
            $content = trim($request->request->get('content', ''));
            $communityName = trim($request->request->get('community', ''));
            $imageFile = $request->files->get('image');

            $errors = [];

            // Validation du titre
            if (empty($title)) {
                $errors['title'] = 'Le titre est requis';
            } elseif (strlen($title) < 3) {
                $errors['title'] = 'Le titre doit contenir au moins 3 caractères';
            } elseif (strlen($title) > 255) {
                $errors['title'] = 'Le titre ne peut pas dépasser 255 caractères';
            }

            // Validation du contenu
            if (!empty($content) && strlen($content) > 10000) {
                $errors['content'] = 'Le contenu ne peut pas dépasser 10 000 caractères';
            }

            // Validation de la communauté
            if (empty($communityName)) {
                $errors['community'] = 'La communauté est requise';
            } elseif (strlen($communityName) > 100) {
                $errors['community'] = 'Le nom de la communauté ne peut pas dépasser 100 caractères';
            }

            // Si erreurs, retourner les erreurs
            if (!empty($errors)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $errors
                ]);
            }

            // Si contenu vide après trim, le mettre à null
            if (empty($content)) {
                $content = null;
            }

            // Gestion de l'image
            $imageUrl = null;
            if ($imageFile && $imageFile->isValid()) {
                // Vérifier le type et la taille
                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                if (!in_array($imageFile->getMimeType(), $allowedTypes)) {
                    return $this->json([
                        'success' => false,
                        'message' => 'Type d\'image non supporté. Utilisez JPG ou PNG.'
                    ]);
                }
                if ($imageFile->getSize() > 5 * 1024 * 1024) { // 5MB
                    return $this->json([
                        'success' => false,
                        'message' => 'L\'image est trop grande. Maximum 5MB.'
                    ]);
                }

                // Générer un nom unique
                $extension = $imageFile->guessExtension();
                $newFilename = uniqid('img_', true) . '.' . $extension;

                // Créer le dossier s'il n'existe pas
                $uploadDir = $this->getParameter('kernel.project_dir') . '/public/images';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                // Déplacer le fichier
                $imageFile->move($uploadDir, $newFilename);
                $imageUrl = '/images/' . $newFilename;
            }

            // Trouver ou créer la communauté
            $community = $this->entityManager->getRepository(ForumCommunity::class)->findOneBy(['communityName' => $communityName]);
            if (!$community) {
                $community = new ForumCommunity();
                $community->setCommunityName($communityName);
                $community->setCommunitySlug(strtolower(str_replace(' ', '-', $communityName)));
                $community->setCommunityCreatedAt(new \DateTimeImmutable());
                $community->setCommunityMemberCount(1);
                $this->entityManager->persist($community);
            }

            // Créer le post
            $post = new ForumPost();
            $post->setPostTitle($title);
            $post->setPostContent($content);
            $post->setPostImageUrl($imageUrl);
            $post->setPostVoteScore(0);
            $post->setPostCommentCount(0);
            $post->setPostViewCount(0);
            $post->setPostIsPinned(false);
            $post->setPostCreatedAt(new \DateTimeImmutable());
            $post->setPostUpdatedAt(null);
            $post->setPostCommunity($community);

            $this->entityManager->persist($post);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Post créé avec succès !',
                'post_id' => $post->getId()
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la création du post: ' . $e->getMessage()
            ]);
        }
    }

    #[Route('/forum/comment/submit', name: 'app_forum_comment_submit', methods: ['POST'])]
    public function submitComment(Request $request): Response
    {
        $postId = $request->request->get('post_id');
        $content = $request->request->get('content');

        if (!$postId || !$content) {
            return $this->json([
                'success' => false,
                'message' => 'Données manquantes'
            ]);
        }

        $post = $this->entityManager->getRepository(ForumPost::class)->find($postId);
        if (!$post) {
            return $this->json([
                'success' => false,
                'message' => 'Post non trouvé'
            ]);
        }

        $comment = new ForumComment();
        $comment->setCommentContent($content);
        $comment->setCommentVoteScore(0);
        $comment->setCommentCreatedAt(new \DateTimeImmutable());
        $comment->setCommentPost($post);

        $this->entityManager->persist($comment);

        // Incrémenter le compteur de commentaires du post
        $post->setPostCommentCount($post->getPostCommentCount() + 1);
        $this->entityManager->persist($post);

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Commentaire ajouté avec succès'
        ]);
    }

    #[Route('/forum/post/{id}/edit', name: 'app_forum_post_edit', methods: ['GET'])]
    public function editPost(int $id): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            throw $this->createNotFoundException('Post non trouvé');
        }

        $communities = $this->entityManager->getRepository(ForumCommunity::class)->findAll();
        $communityOptions = [];
        foreach ($communities as $community) {
            $communityOptions[] = $community->getCommunityName();
        }

        return $this->render('forum_edit.html.twig', [
            'post' => $post,
            'communityOptions' => $communityOptions,
        ]);
    }

    #[Route('/forum/post/{id}/update', name: 'app_forum_post_update', methods: ['POST'])]
    public function updatePost(Request $request, int $id): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            return $this->json([
                'success' => false,
                'message' => 'Post non trouvé'
            ]);
        }

        $title = $request->request->get('title');
        $content = $request->request->get('content');
        $communityName = $request->request->get('community');

        if (!$title || !$content || !$communityName) {
            return $this->json([
                'success' => false,
                'message' => 'Tous les champs sont requis'
            ]);
        }

        // Trouver ou créer la communauté
        $community = $this->entityManager->getRepository(ForumCommunity::class)->findOneBy(['communityName' => $communityName]);
        if (!$community) {
            $community = new ForumCommunity();
            $community->setCommunityName($communityName);
            $community->setCommunitySlug(strtolower(str_replace(' ', '-', $communityName)));
            $community->setCommunityCreatedAt(new \DateTimeImmutable());
            $community->setCommunityMemberCount(1);
            $this->entityManager->persist($community);
        }

        $post->setPostTitle($title);
        $post->setPostContent($content);
        $post->setPostCommunity($community);
        $post->setPostUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Post modifié avec succès'
        ]);
    }

    #[Route('/forum/post/{id}/delete', name: 'app_forum_post_delete', methods: ['POST'])]
    public function deletePost(int $id): Response
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            return $this->json([
                'success' => false,
                'message' => 'Post non trouvé'
            ]);
        }

        // Supprimer tous les commentaires associés
        $comments = $post->getPostComments();
        foreach ($comments as $comment) {
            $this->entityManager->remove($comment);
        }

        $this->entityManager->remove($post);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Post supprimé avec succès'
        ]);
    }

    #[Route('/forum/saved', name: 'app_forum_saved')]
    public function saved(Request $request): Response
    {
        $session = $request->getSession();
        $savedPostIds = $session->get('saved_posts', []);

        // Récupérer seulement les posts sauvegardés
        $posts = [];
        if (!empty($savedPostIds)) {
            $savedPosts = $this->entityManager->getRepository(ForumPost::class)->findBy(['id' => $savedPostIds]);
            foreach ($savedPosts as $post) {
                $comments = $this->getComments($post->getId());
                $posts[] = [
                    'id' => $post->getId(),
                    'title' => $post->getPostTitle(),
                    'author' => 'Utilisateur', // TODO: Système d'utilisateurs
                    'author_avatar' => 'U',
                    'community' => $post->getPostCommunity() ? $post->getPostCommunity()->getCommunityName() : 'Communauté',
                    'community_color' => '#EFBE54', // TODO: Couleur par communauté
                    'time_ago' => $this->timeAgo($post->getPostCreatedAt()),
                    'upvotes' => $post->getPostVoteScore(),
                    'downvotes' => 0, // TODO: Système de votes
                    'comments' => $post->getPostCommentCount(),
                    'content' => $post->getPostContent(),
                    'image' => $post->getPostImageUrl(),
                    'user_vote' => null,
                    'saved' => true,
                    'comments_list' => $comments,
                ];
            }
        }

        // Communautés populaires depuis la DB
        $communities = $this->entityManager->getRepository(ForumCommunity::class)->findAll();
        $popularCommunities = [];
        foreach ($communities as $community) {
            $popularCommunities[] = [
                'name' => $community->getCommunityName(),
                'members' => $community->getCommunityMemberCount() . 'k',
                'color' => '#EFBE54',
            ];
        }

        // Statistiques
        $stats = [
            'members' => '1,254',
            'online' => '42',
            'posts_today' => '28',
        ];

        return $this->render('forum_saved.html.twig', [
            'posts' => $posts,
            'popularCommunities' => $popularCommunities,
            'stats' => $stats,
        ]);
    }

    // Données de test
    private function getPostsData(string $filter): array
    {
        $allPosts = [
            [
                'id' => 1,
                'title' => 'Ma dernière peinture à l\'huile : "Les oliviers de Sfax"',
                'author' => 'ArtisteSfaxien',
                'author_avatar' => 'AS',
                'community' => 'Peinture Tunisie',
                'community_color' => '#EFBE54',
                'time_ago' => 'il y a 2 heures',
                'upvotes' => 142,
                'downvotes' => 7,
                'comments' => 28,
                'content' => 'J\'ai passé 3 mois sur cette toile 80x120cm. J\'ai utilisé principalement des ocres naturelles de la région. Qu\'en pensez-vous ?',
                'image' => '/images/art1.jpg',
                'user_vote' => 'up', // up, down, ou null
                'saved' => false,
            ],
            [
                'id' => 2,
                'title' => 'Besoin de conseils pour une première exposition',
                'author' => 'NouvelArtiste',
                'author_avatar' => 'NA',
                'community' => 'Conseils Art',
                'community_color' => '#4F2E14',
                'time_ago' => 'il y a 5 heures',
                'upvotes' => 89,
                'downvotes' => 2,
                'comments' => 42,
                'content' => 'Je prépare ma première exposition à Tunis. Combien d\'œuvres recommandez-vous ? Comment fixer les prix ?',
                'image' => null,
                'user_vote' => null,
                'saved' => true,
            ],
            [
                'id' => 3,
                'title' => 'Exposition collective gratuite à la Marsa ce weekend',
                'author' => 'GalerieMedina',
                'author_avatar' => 'GM',
                'community' => 'Événements',
                'community_color' => '#D0D488',
                'time_ago' => 'il y a 1 jour',
                'upvotes' => 210,
                'downvotes' => 5,
                'comments' => 56,
                'content' => 'Vernissage samedi à 18h avec 15 artistes contemporains tunisiens. Buffet offert.',
                'image' => '/images/event2.jpg',
                'user_vote' => 'up',
                'saved' => false,
            ],
            [
                'id' => 4,
                'title' => 'Mon voyage artistique à travers le sud tunisien',
                'author' => 'NomadeCréatif',
                'author_avatar' => 'NC',
                'community' => 'Voyage Art',
                'community_color' => '#9C6F44',
                'time_ago' => 'il y a 2 jours',
                'upvotes' => 312,
                'downvotes' => 12,
                'comments' => 78,
                'content' => '45 jours, 8 villes, 120 croquis. Voici mon carnet de voyage artistique à travers la Tunisie.',
                'image' => '/images/travel.jpg',
                'user_vote' => null,
                'saved' => false,
            ],
        ];

        // Filtrer selon le type
        if ($filter === 'recent') {
            usort($allPosts, fn($a, $b) => $b['id'] <=> $a['id']);
        } elseif ($filter === 'suivi') {
            // Simuler les posts suivis
            $allPosts = array_slice($allPosts, 0, 2);
        }

        return $allPosts;
    }

    private function getPostDetail(int $id): array
    {
        $posts = $this->getPostsData('populaire');
        foreach ($posts as $post) {
            if ($post['id'] == $id) {
                return $post;
            }
        }
        
        return $posts[0]; // Fallback
    }

    private function getComments(int $postId): array
    {
        $post = $this->entityManager->getRepository(ForumPost::class)->find($postId);
        if (!$post) {
            return [];
        }

        $comments = $post->getPostComments();
        $formattedComments = [];

        foreach ($comments as $comment) {
            $formattedComments[] = [
                'id' => $comment->getId(),
                'author' => 'Utilisateur', // TODO: Ajouter un système d'utilisateurs
                'author_avatar' => 'U',
                'time_ago' => $this->timeAgo($comment->getCommentCreatedAt()),
                'upvotes' => $comment->getCommentVoteScore(),
                'content' => $comment->getCommentContent(),
                'replies' => [] // TODO: Implémenter les réponses aux commentaires
            ];
        }

        return $formattedComments;
    }

    private function getPostsFromDB(string $filter, Request $request = null): array
    {
        if ($filter === 'suivi') {
            if (!$request) {
                return [];
            }
            $session = $request->getSession();
            $userIdentifier = $session->getId();
            $followedCommunities = $this->entityManager->getRepository(FollowedCommunity::class)->findBy(['userIdentifier' => $userIdentifier]);
            $communityIds = array_map(fn($fc) => $fc->getCommunity()->getId(), $followedCommunities);
            if (empty($communityIds)) {
                return [];
            }
            $posts = $this->entityManager->getRepository(ForumPost::class)->findBy(['postCommunity' => $communityIds]);
        } else {
            $posts = $this->entityManager->getRepository(ForumPost::class)->findAll();
        }

        $formattedPosts = [];

        foreach ($posts as $post) {
            $comments = $this->getComments($post->getId());
            $formattedPosts[] = [
                'id' => $post->getId(),
                'title' => $post->getPostTitle(),
                'author' => 'Utilisateur', // TODO: Système d'utilisateurs
                'author_avatar' => 'U',
                'community' => $post->getPostCommunity() ? $post->getPostCommunity()->getCommunityName() : 'Communauté',
                'community_color' => '#EFBE54', // TODO: Couleur par communauté
                'time_ago' => $this->timeAgo($post->getPostCreatedAt()),
                'upvotes' => $post->getPostVoteScore(),
                'downvotes' => 0, // TODO: Système de votes
                'comments' => $post->getPostCommentCount(),
                'content' => $post->getPostContent(),
                'image' => $post->getPostImageUrl(),
                'user_vote' => null,
                'saved' => false,
                'comments_list' => $comments,
            ];
        }

        // Filtrer selon le type
        if ($filter === 'recent') {
            usort($formattedPosts, fn($a, $b) => $b['id'] <=> $a['id']);
        } elseif ($filter === 'populaire') {
            usort($formattedPosts, fn($a, $b) => $b['upvotes'] <=> $a['upvotes']);
        } elseif ($filter === 'suivi') {
            // Pour suivi, trier par récent
            usort($formattedPosts, fn($a, $b) => $b['id'] <=> $a['id']);
        }

        return $formattedPosts;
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
