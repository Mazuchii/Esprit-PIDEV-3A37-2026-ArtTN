<?php

namespace App\Repository;

use App\Entity\ForumVote;
use App\Entity\ForumPost;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForumVote>
 */
class ForumVoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForumVote::class);
    }

    /**
     * Find a vote by user and post
     */
    public function findByUserAndPost(User $user, ForumPost $post): ?ForumVote
    {
        return $this->createQueryBuilder('v')
            ->where('v.user = :user')
            ->andWhere('v.post = :post')
            ->setParameter('user', $user)
            ->setParameter('post', $post)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get all votes for a specific post
     */
    public function findByPost(ForumPost $post): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.post = :post')
            ->setParameter('post', $post)
            ->getQuery()
            ->getResult();
    }

    /**
     * Count upvotes for a post
     */
    public function countUpvotes(ForumPost $post): int
    {
        return $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.post = :post')
            ->andWhere('v.voteType = 1')
            ->setParameter('post', $post)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count downvotes for a post
     */
    public function countDownvotes(ForumPost $post): int
    {
        return $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.post = :post')
            ->andWhere('v.voteType = -1')
            ->setParameter('post', $post)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Calculate vote score for a post (upvotes - downvotes)
     */
    public function calculateVoteScore(ForumPost $post): int
    {
        return $this->createQueryBuilder('v')
            ->select('SUM(v.voteType)')
            ->where('v.post = :post')
            ->setParameter('post', $post)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;
    }

    /**
     * Get all votes by a specific user
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }

    /**
     * Get post IDs voted by user with their vote types
     */
    public function getUserVotesForPosts(User $user, array $postIds): array
    {
        if (empty($postIds)) {
            return [];
        }

        $votes = $this->createQueryBuilder('v')
            ->select('p.id as post_id, v.voteType')
            ->join('v.post', 'p')
            ->where('v.user = :user')
            ->andWhere('p.id IN (:postIds)')
            ->setParameter('user', $user)
            ->setParameter('postIds', $postIds)
            ->getQuery()
            ->getResult();

        $result = [];
        foreach ($votes as $vote) {
            $result[$vote['post_id']] = $vote['voteType'];
        }

        return $result;
    }
}
