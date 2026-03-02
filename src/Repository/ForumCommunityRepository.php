<?php

namespace App\Repository;

use App\Entity\ForumCommunity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForumCommunity>
 */
class ForumCommunityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForumCommunity::class);
    }

    /**
     * @return ForumCommunity[] Returns an array of ForumCommunity objects
     */
    public function findPopularCommunities(int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.communityMemberCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return ForumCommunity[] Returns all ForumCommunity objects for dropdowns
     */
    public function findAllForDropdown(int $limit = 100): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.communityName', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    //    public function findOneBySomeField($value): ?ForumCommunity
    //    {
    //        return $this->createQueryBuilder('f')
    //            ->andWhere('f.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
