<?php

namespace App\EventSubscriber;

use App\Entity\ForumPost;
use App\Entity\ForumComment;
use App\Service\PythonModerationService;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;

class ModerationSubscriber implements EventSubscriberInterface
{
    private PythonModerationService $moderationService;

    public function __construct(PythonModerationService $moderationService)
    {
        $this->moderationService = $moderationService;
    }

    public function getSubscribedEvents(): array
    {
        return [
            Events::postPersist,
        ];
    }

    public function postPersist(LifecycleEventArgs $args): void
    {
        $entity = $args->getObject();
        $entityManager = $args->getObjectManager();

        // Handle ForumPost
        if ($entity instanceof ForumPost) {
            $this->moderatePost($entity, $entityManager);
        }

        // Handle ForumComment
        if ($entity instanceof ForumComment) {
            $this->moderateComment($entity, $entityManager);
        }
    }

    private function moderatePost(ForumPost $post, $entityManager): void
    {
        // Combine title and content for analysis
        $contentToAnalyze = $post->getPostTitle() . ' ' . $post->getPostContent();
        
        // Analyze content
        $result = $this->moderationService->analyze($contentToAnalyze);
        
        // Update post with moderation results
        $post->setModerationScore($result['score']);
        $post->setModerationStatus($result['status']);
        $post->setModerationReason(implode(', ', $result['reasons']));
        
        // Persist changes
        $entityManager->flush();
    }

    private function moderateComment(ForumComment $comment, $entityManager): void
    {
        // Analyze comment content
        $result = $this->moderationService->analyze($comment->getCommentContent());
        
        // Update comment with moderation results
        $comment->setModerationScore($result['score']);
        $comment->setModerationStatus($result['status']);
        $comment->setModerationReason(implode(', ', $result['reasons']));
        
        // Persist changes
        $entityManager->flush();
    }
}
