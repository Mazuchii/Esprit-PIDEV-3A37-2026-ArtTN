<?php

namespace App\Repository;

use App\Entity\CommandeConfirme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommandeConfirme>
 */
class CommandeConfirmeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommandeConfirme::class);
    }

    /**
     * Get statistics of orders by product - Optimized with GROUP BY
     * @return array<int, mixed>
     */
    public function getStatisticsByProduct(): array
    {
        return $this->createQueryBuilder('cc')
            ->select('p.id as productId', 'p.nom as productName', 'SUM(cc.quantite) as totalQuantity', 'SUM(cc.prixTotal) as totalRevenue')
            ->innerJoin('cc.produit', 'p')
            ->innerJoin('cc.commande', 'c')
            ->where('c.status = :confirmed')
            ->setParameter('confirmed', 'confirmed')
            ->groupBy('p.id', 'p.nom')
            ->orderBy('totalQuantity', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get statistics by month for a specific product
     * Note: Grouping is done in PHP due to DQL limitations with date functions
     * @return array<int, array{month: int, year: int, totalQuantity: int, totalRevenue: float|int}>
     */
    public function getStatisticsByMonthForProduct(int $productId): array
    {
        // Fetch all confirmed orders for this product
        $results = $this->createQueryBuilder('cc')
            ->innerJoin('cc.commande', 'c')
            ->innerJoin('cc.produit', 'p')
            ->where('c.status = :confirmed')
            ->andWhere('p.id = :productId')
            ->setParameter('confirmed', 'confirmed')
            ->setParameter('productId', $productId)
            ->getQuery()
            ->getResult();
        
        // Group by month and year in PHP
        $grouped = [];
        foreach ($results as $result) {
            $date = $result->getCommande()->getDate();
            if ($date === null) continue;
            $key = $date->format('Y-n'); // Year-Month key
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'month' => (int)$date->format('m'),
                    'year' => (int)$date->format('Y'),
                    'totalQuantity' => 0,
                    'totalRevenue' => 0
                ];
            }
            $grouped[$key]['totalQuantity'] += $result->getQuantite();
            $grouped[$key]['totalRevenue'] += $result->getPrixTotal();
        }
        
        // Sort by year then month
        usort($grouped, function($a, $b) {
            if ($a['year'] !== $b['year']) {
                return $a['year'] - $b['year'];
            }
            return $a['month'] - $b['month'];
        });
        
        return $grouped;
    }

    /**
     * Get monthly statistics for all products
     * Note: Grouping is done in PHP due to DQL limitations with date functions
     * @return array<int, array{month: int, year: int, totalQuantity: int, totalRevenue: float|int}>
     */
    public function getMonthlyStatistics(): array
    {
        // Fetch all confirmed orders
        $results = $this->createQueryBuilder('cc')
            ->innerJoin('cc.commande', 'c')
            ->where('c.status = :confirmed')
            ->setParameter('confirmed', 'confirmed')
            ->getQuery()
            ->getResult();
        
        // Group by month and year in PHP
        $grouped = [];
        foreach ($results as $result) {
            $date = $result->getCommande()->getDate();
            if ($date === null) continue;
            $key = $date->format('Y-n'); // Year-Month key
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'month' => (int)$date->format('m'),
                    'year' => (int)$date->format('Y'),
                    'totalQuantity' => 0,
                    'totalRevenue' => 0
                ];
            }
            $grouped[$key]['totalQuantity'] += $result->getQuantite();
            $grouped[$key]['totalRevenue'] += $result->getPrixTotal();
        }
        
        // Sort by year then month
        usort($grouped, function($a, $b) {
            if ($a['year'] !== $b['year']) {
                return $a['year'] - $b['year'];
            }
            return $a['month'] - $b['month'];
        });
        
        return $grouped;
    }

    /**
     * Find cart items with eager loading - avoids N+1 query problem
     * @return CommandeConfirme[]
     */
    public function findCartItemsWithDetails(int $commandeId): array
    {
        return $this->createQueryBuilder('cc')
            ->leftJoin('cc.produit', 'p')
            ->addSelect('p')
            ->where('cc.commande = :commandeId')
            ->setParameter('commandeId', $commandeId)
            ->getQuery()
            ->getResult();
    }
}
