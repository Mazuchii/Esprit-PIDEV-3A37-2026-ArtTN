<?php

namespace App\Repository;

use App\Entity\ForumPost;
use App\Entity\ForumCommunity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForumPost>
 *
 * @method ForumPost|null find($id, $lockMode = null, $lockVersion = null)
 * @method ForumPost|null findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 * @method array<int, ForumPost> findAll()
 * @method array<int, ForumPost> findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class ForumPostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForumPost::class);
    }

    /**
     * Find approved posts with comment counts in a single optimized query
     * Returns array with post data and comment counts
     *
     * @return array<int, array{post: ForumPost, author_name: string, author_id: int|null, author_avatar: string, community_name: string, community_color: string, comment_count: int}>
     */
    public function findApprovedPostsWithCounts(?int $limit = null, ?int $offset = null, ?string $orderBy = 'recent'): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.postAuthor', 'a')
            ->leftJoin('p.postCommunity', 'c')
            ->addSelect('a', 'c')
            ->where('p.moderationStatus = :approved')
            ->setParameter('approved', 'approved');

        // Apply ordering
        switch ($orderBy) {
            case 'populaire':
                // For popular, we'll get all and sort by vote score in PHP
                // or use a subquery for vote score
                break;
            case 'suivi':
            case 'recent':
            default:
                $qb->orderBy('p.postCreatedAt', 'DESC');
                break;
        }

        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        if ($offset !== null) {
            $qb->setFirstResult($offset);
        }

        $posts = $qb->getQuery()->getResult();

        // Get comment counts in a single batch query
        $postIds = array_map(fn($post) => $post->getId(), $posts);
        $commentCounts = $this->getCommentCountsBatch($postIds);

        // Format results
        $results = [];
        foreach ($posts as $post) {
            $author = $post->getPostAuthor();
            $community = $post->getPostCommunity();
            
            $results[] = [
                'post' => $post,
                'author_name' => $author ? ($author->getPrenom() . ' ' . $author->getNom()) : 'Utilisateur',
                'author_id' => $author?->getId(),
                'author_avatar' => $author ? substr($author->getPrenom() ?? '', 0, 1) . substr($author->getNom() ?? '', 0, 1) : 'U',
                'community_name' => $community ? $community->getCommunityName() : 'Communauté',
                'community_color' => '#EFBE54',
                'comment_count' => $commentCounts[$post->getId()] ?? 0,
            ];
        }

        return $results;
    }

    /**
     * Find approved posts by community IDs with comment counts
     *
     * @param array<int, int> $communityIds
     * @return array<int, array{post: ForumPost, author_name: string, author_id: int|null, author_avatar: string, community_name: string, community_color: string, comment_count: int}>
     */
    public function findApprovedPostsByCommunities(array $communityIds, ?int $limit = null, ?int $offset = null): array
    {
        if (empty($communityIds)) {
            return [];
        }

        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.postAuthor', 'a')
            ->leftJoin('p.postCommunity', 'c')
            ->addSelect('a', 'c')
            ->where('p.moderationStatus = :approved')
            ->andWhere('c.id IN (:communityIds)')
            ->setParameter('approved', 'approved')
            ->setParameter('communityIds', $communityIds)
            ->orderBy('p.postCreatedAt', 'DESC');

        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        if ($offset !== null) {
            $qb->setFirstResult($offset);
        }

        $posts = $qb->getQuery()->getResult();

        // Get comment counts in a single batch query
        $postIds = array_map(fn($post) => $post->getId(), $posts);
        $commentCounts = $this->getCommentCountsBatch($postIds);

        // Format results
        $results = [];
        foreach ($posts as $post) {
            $author = $post->getPostAuthor();
            $community = $post->getPostCommunity();
            
            $results[] = [
                'post' => $post,
                'author_name' => $author ? ($author->getPrenom() . ' ' . $author->getNom()) : 'Utilisateur',
                'author_id' => $author?->getId(),
                'author_avatar' => $author ? substr($author->getPrenom() ?? '', 0, 1) . substr($author->getNom() ?? '', 0, 1) : 'U',
                'community_name' => $community ? $community->getCommunityName() : 'Communauté',
                'community_color' => '#EFBE54',
                'comment_count' => $commentCounts[$post->getId()] ?? 0,
            ];
        }

        return $results;
    }

    /**
     * Batch get comment counts for multiple posts in one query
     * Returns array with post_id as key and count as value
     *
     * @param array<int, int> $postIds
     * @return array<int, int>
     */
    public function getCommentCountsBatch(array $postIds): array
    {
        if (empty($postIds)) {
            return [];
        }

        $results = $this->createQueryBuilder('p')
            ->select('p.id as post_id, COUNT(com.id) as comment_count')
            ->leftJoin('p.postComments', 'com')
            ->where('p.id IN (:postIds)')
            ->andWhere('com.moderationStatus = :approved')
            ->setParameter('postIds', $postIds)
            ->setParameter('approved', 'approved')
            ->groupBy('p.id')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($postIds as $id) {
            $counts[$id] = 0;
        }

        foreach ($results as $row) {
            $counts[$row['post_id']] = (int) $row['comment_count'];
        }

        return $counts;
    }

    /**
     * Count total approved posts
     */
    public function countApprovedPosts(): int
    {
        $result = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.moderationStatus = :approved')
            ->setParameter('approved', 'approved')
            ->getQuery()
            ->getSingleScalarResult();

        return is_int($result) ? $result : 0;
    }

    /**
     * Count approved posts in specific communities
     *
     * @param array<int, int> $communityIds
     */
    public function countApprovedPostsByCommunities(array $communityIds): int
    {
        if (empty($communityIds)) {
            return 0;
        }

        $result = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->leftJoin('p.postCommunity', 'c')
            ->where('p.moderationStatus = :approved')
            ->andWhere('c.id IN (:communityIds)')
            ->setParameter('approved', 'approved')
            ->setParameter('communityIds', $communityIds)
            ->getQuery()
            ->getSingleScalarResult();

        return is_int($result) ? $result : 0;
    }

    //    /**
    //     * @return ForumPost[] Returns an array of ForumPost objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('f')
    //            ->andWhere('f.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('f.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?ForumPost
    //    {
    //        return $this->createQueryBuilder('f')
    //            ->andWhere('f.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
