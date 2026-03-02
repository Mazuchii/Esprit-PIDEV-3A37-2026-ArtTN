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
    public function findByUserAndPost(?User $user, ForumPost $post): ?ForumVote
    {
        if (!$user) {
            return null;
        }
        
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
        $result = $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.post = :post')
            ->andWhere('v.voteType = 1')
            ->setParameter('post', $post)
            ->getQuery()
            ->getSingleScalarResult();

        return is_int($result) ? $result : 0;
    }

    /**
     * Count downvotes for a post
     */
    public function countDownvotes(ForumPost $post): int
    {
        $result = $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.post = :post')
            ->andWhere('v.voteType = -1')
            ->setParameter('post', $post)
            ->getQuery()
            ->getSingleScalarResult();

        return is_int($result) ? $result : 0;
    }

    /**
     * Calculate vote score for a post (upvotes - downvotes)
     */
    public function calculateVoteScore(ForumPost $post): int
    {
        $result = $this->createQueryBuilder('v')
            ->select('SUM(v.voteType)')
            ->where('v.post = :post')
            ->setParameter('post', $post)
            ->getQuery()
            ->getSingleScalarResult();

        return is_int($result) ? $result : 0;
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
    public function getUserVotesForPosts(?User $user, array $postIds): array
    {
        if (!$user || empty($postIds)) {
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

    /**
     * Batch get vote counts (upvotes and downvotes) for multiple posts in one query
     * Returns array with post_id as key and ['upvotes' => int, 'downvotes' => int] as value
     */
    public function getVoteCountsForPosts(array $postIds): array
    {
        if (empty($postIds)) {
            return [];
        }

        // Get upvote counts
        $upvotes = $this->createQueryBuilder('v')
            ->select('p.id as post_id, COUNT(v.id) as cnt')
            ->join('v.post', 'p')
            ->where('p.id IN (:postIds)')
            ->andWhere('v.voteType = 1')
            ->setParameter('postIds', $postIds)
            ->groupBy('p.id')
            ->getQuery()
            ->getResult();

        // Get downvote counts
        $downvotes = $this->createQueryBuilder('v')
            ->select('p.id as post_id, COUNT(v.id) as cnt')
            ->join('v.post', 'p')
            ->where('p.id IN (:postIds)')
            ->andWhere('v.voteType = -1')
            ->setParameter('postIds', $postIds)
            ->groupBy('p.id')
            ->getQuery()
            ->getResult();

        // Combine results
        $result = [];
        foreach ($postIds as $id) {
            $result[$id] = ['upvotes' => 0, 'downvotes' => 0];
        }

        foreach ($upvotes as $row) {
            $result[$row['post_id']]['upvotes'] = (int) $row['cnt'];
        }

        foreach ($downvotes as $row) {
            $result[$row['post_id']]['downvotes'] = (int) $row['cnt'];
        }

        return $result;
    }

    /**
     * Get vote score for multiple posts in one query
     * Returns array with post_id as key and score (upvotes - downvotes) as value
     */
    public function getVoteScoresForPosts(array $postIds): array
    {
        if (empty($postIds)) {
            return [];
        }

        $results = $this->createQueryBuilder('v')
            ->select('p.id as post_id, COALESCE(SUM(v.voteType), 0) as score')
            ->join('v.post', 'p')
            ->where('p.id IN (:postIds)')
            ->setParameter('postIds', $postIds)
            ->groupBy('p.id')
            ->getQuery()
            ->getResult();

        $scores = [];
        foreach ($postIds as $id) {
            $scores[$id] = 0;
        }

        foreach ($results as $row) {
            $scores[$row['post_id']] = (int) $row['score'];
        }

        return $scores;
    }
}
