<?php

namespace App\Repository;

use App\Entity\Produit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Produit>
 */
class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /**
     * Find all products with their order counts - optimized for statistics
     */
    public function findAllWithOrderCount(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.commandeConfirmes', 'cc')
            ->addSelect('COUNT(cc.id) as orderCount')
            ->groupBy('p.id')
            ->orderBy('orderCount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find products with pagination and search - optimized query
     */
    public function findWithSearch(string $q, string $sort, int $limit, int $offset): array
    {
        $queryBuilder = $this->createQueryBuilder('p');
        
        if (!empty($q)) {
            $queryBuilder->andWhere('p.nom LIKE :q OR p.description LIKE :q')
                         ->setParameter('q', '%' . $q . '%');
        }

        // Apply sorting
        if ($sort === 'price_asc') {
            $queryBuilder->orderBy('p.prix', 'ASC');
        } elseif ($sort === 'price_desc') {
            $queryBuilder->orderBy('p.prix', 'DESC');
        } else {
            $queryBuilder->orderBy('p.prix', 'DESC');
        }

        return $queryBuilder->setMaxResults($limit)
                           ->setFirstResult($offset)
                           ->getQuery()
                           ->getResult();
    }

    /**
     * Count products with search query
     */
    public function countWithSearch(string $q): int
    {
        $queryBuilder = $this->createQueryBuilder('p');
        
        if (!empty($q)) {
            $queryBuilder->andWhere('p.nom LIKE :q OR p.description LIKE :q')
                         ->setParameter('q', '%' . $q . '%');
        }

        return $queryBuilder->select('COUNT(p.id)')
                           ->getQuery()
                           ->getSingleScalarResult();
    }

    /**
     * Find products with low stock for alerts
     */
    public function findLowStockProducts(int $threshold = 10): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.commandeConfirmes', 'cc')
            ->groupBy('p.id')
            ->having('COALESCE(SUM(cc.quantite), 0) < :threshold')
            ->setParameter('threshold', $threshold)
            ->orderBy('p.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
