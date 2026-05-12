<?php

namespace App\Service;

use App\Entity\ForumPost;
use App\Entity\PostView;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class ViewTrackingService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function recordView(ForumPost $post, ?User $user): bool
    {
        if (!$user instanceof User) {
            return false;
        }

        $existingView = $this->entityManager->getRepository(PostView::class)->findOneBy([
            'postId' => $post->getId(),
            'userId' => $user->getId(),
        ]);

        if ($existingView instanceof PostView) {
            return false;
        }

        $view = (new PostView())
            ->setPostId((int) $post->getId())
            ->setUserId((int) $user->getId());

        $post->setViews(($post->getViews() ?? 0) + 1);

        $this->entityManager->persist($view);
        $this->entityManager->flush();

        return true;
    }
}
