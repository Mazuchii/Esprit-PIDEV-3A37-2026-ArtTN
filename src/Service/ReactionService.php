<?php

namespace App\Service;

use App\Entity\ForumPost;
use App\Entity\PostReaction;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class ReactionService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function toggle(ForumPost $post, User $user, string $reactionType): array
    {
        $reactionType = strtoupper($reactionType);
        if (!in_array($reactionType, ['LIKE', 'DISLIKE'], true)) {
            throw new \InvalidArgumentException('Reaction invalide.');
        }

        $repository = $this->entityManager->getRepository(PostReaction::class);
        $reaction = $repository->findOneBy([
            'postId' => $post->getId(),
            'userId' => $user->getId(),
        ]);

        $activeType = null;

        if (!$reaction instanceof PostReaction) {
            $reaction = (new PostReaction())
                ->setPostId((int) $post->getId())
                ->setUserId((int) $user->getId())
                ->setReactionType($reactionType);
            $this->entityManager->persist($reaction);
            $this->increment($post, $reactionType);
            $activeType = $reactionType;
        } elseif ($reaction->getReactionType() === $reactionType) {
            $this->decrement($post, $reactionType);
            $this->entityManager->remove($reaction);
        } else {
            $oldType = (string) $reaction->getReactionType();
            $this->decrement($post, $oldType);
            $reaction->setReactionType($reactionType);
            $this->increment($post, $reactionType);
            $activeType = $reactionType;
        }

        $this->entityManager->flush();

        return [
            'user_reaction' => $activeType,
            'user_vote' => $activeType === 'LIKE' ? 'up' : ($activeType === 'DISLIKE' ? 'down' : null),
            'likes' => $post->getLikes(),
            'dislikes' => $post->getDislikes(),
            'score' => $post->getPostVoteScore(),
        ];
    }

    public function getUserReaction(ForumPost $post, ?User $user): ?string
    {
        if (!$user instanceof User) {
            return null;
        }

        $reaction = $this->entityManager->getRepository(PostReaction::class)->findOneBy([
            'postId' => $post->getId(),
            'userId' => $user->getId(),
        ]);

        return $reaction instanceof PostReaction ? $reaction->getReactionType() : null;
    }

    private function increment(ForumPost $post, string $reactionType): void
    {
        if ($reactionType === 'LIKE') {
            $post->setLikes(($post->getLikes() ?? 0) + 1);
            return;
        }

        $post->setDislikes(($post->getDislikes() ?? 0) + 1);
    }

    private function decrement(ForumPost $post, string $reactionType): void
    {
        if ($reactionType === 'LIKE') {
            $post->setLikes(max(0, ($post->getLikes() ?? 0) - 1));
            return;
        }

        if ($reactionType === 'DISLIKE') {
            $post->setDislikes(max(0, ($post->getDislikes() ?? 0) - 1));
        }
    }
}
