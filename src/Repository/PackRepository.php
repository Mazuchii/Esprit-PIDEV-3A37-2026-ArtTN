<?php

namespace App\Repository;

use App\Entity\Evenement;
use App\Entity\Pack;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pack>
 */
class PackRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pack::class);
    }

    /**
     * @return Pack[]
     */
    public function findByEvenementOrdered(Evenement $evenement): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.evenement = :evenement')
            ->setParameter('evenement', $evenement)
            ->orderBy('p.montant', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Pack[]
     */
    public function findAllOrderedForDashboard(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.evenement', 'e')
            ->addSelect('e')
            ->orderBy('p.montant', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
