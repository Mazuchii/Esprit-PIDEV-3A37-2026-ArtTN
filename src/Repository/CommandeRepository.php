<?php

namespace App\Repository;

use App\Entity\Commande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    /**
     * Find user's cart with items - optimized with eager loading
     */
    public function findUserCartWithItems(int $userId, string $cartNum): ?Commande
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.commandeConfirmes', 'cc')
            ->addSelect('cc')
            ->leftJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('c.user = :userId')
            ->andWhere('c.num = :cartNum')
            ->setParameter('userId', $userId)
            ->setParameter('cartNum', $cartNum)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find user's pending orders
     */
    public function findUserPendingOrders(int $userId): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.commandeConfirmes', 'cc')
            ->addSelect('cc')
            ->leftJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('c.user = :userId')
            ->andWhere('c.status = :pending')
            ->setParameter('userId', $userId)
            ->setParameter('pending', 'pending')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find user's confirmed orders with items - optimized for history
     */
    public function findUserConfirmedOrders(int $userId): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.commandeConfirmes', 'cc')
            ->addSelect('cc')
            ->leftJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('c.user = :userId')
            ->andWhere('c.status = :confirmed')
            ->setParameter('userId', $userId)
            ->setParameter('confirmed', 'confirmed')
            ->orderBy('c.date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count orders by status
     */
    public function countByStatus(string $status): int
    {
        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
