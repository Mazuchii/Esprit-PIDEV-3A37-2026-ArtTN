<?php

namespace App\Repository;

use App\Entity\ModerationLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ModerationLog>
 */
class ModerationLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ModerationLog::class);
    }

    /**
     * Trouve les logs de modération pour un commentaire spécifique
     */
    public function findByComment(int $commentId): array
    {
        return $this->createQueryBuilder('ml')
            ->andWhere('ml.comment = :commentId')
            ->setParameter('commentId', $commentId)
            ->orderBy('ml.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les logs de modération par modérateur
     */
    public function findByModerator(int $moderatorId, int $limit = 50): array
    {
        return $this->createQueryBuilder('ml')
            ->andWhere('ml.moderator = :moderatorId')
            ->setParameter('moderatorId', $moderatorId)
            ->orderBy('ml.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les actions de modération par statut
     */
    public function countActionsByStatus(): array
    {
        return $this->createQueryBuilder('ml')
            ->select('ml.newStatus, COUNT(ml.id) as count')
            ->groupBy('ml.newStatus')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les logs récents pour le dashboard
     */
    public function findRecentLogs(int $limit = 20): array
    {
        return $this->createQueryBuilder('ml')
            ->leftJoin('ml.comment', 'c')
            ->leftJoin('ml.user', 'u')
            ->leftJoin('ml.moderator', 'm')
            ->addSelect('c', 'u', 'm')
            ->orderBy('ml.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
