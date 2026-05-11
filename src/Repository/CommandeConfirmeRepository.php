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

//    /**
//     * @return CommandeConfirme[] Returns an array of CommandeConfirme objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('c.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?CommandeConfirme
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }

    /**
     * Get statistics of orders by product
     * Returns array with product name, total quantity sold, total revenue
     */
    public function getStatisticsByProduct(): array
    {
        return $this->createQueryBuilder('cc')
            ->select('p.id as productId', 'p.nom as productName', 'SUM(cc.quantite) as totalQuantity', 'SUM(cc.prixTotal * cc.quantite) as totalRevenue')
            ->innerJoin('cc.produit', 'p')
            ->innerJoin('cc.commande', 'c')
            ->where('c.status = :confirmed')
            ->setParameter('confirmed', 'CONFIRMED')
            ->groupBy('p.id', 'p.nom')
            ->orderBy('totalQuantity', 'DESC')
            ->getQuery()
            ->getResult();
    }

/**
     * Get statistics by month for a specific product
     */
    public function getStatisticsByMonthForProduct(int $productId): array
    {
        // Fetch all confirmed orders for this product and process in PHP
        $results = $this->createQueryBuilder('cc')
            ->innerJoin('cc.commande', 'c')
            ->innerJoin('cc.produit', 'p')
            ->where('c.status = :confirmed')
            ->andWhere('p.id = :productId')
            ->setParameter('confirmed', 'CONFIRMED')
            ->setParameter('productId', $productId)
            ->getQuery()
            ->getResult();
        
        // Group by month and year in PHP
        $grouped = [];
        foreach ($results as $result) {
            $date = $result->getCommande()->getDate();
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
            $grouped[$key]['totalRevenue'] += (float) $result->getPrixTotal();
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
     */
    public function getMonthlyStatistics(): array
    {
        // Fetch all confirmed orders and process in PHP
        $results = $this->createQueryBuilder('cc')
            ->innerJoin('cc.commande', 'c')
            ->where('c.status = :confirmed')
            ->setParameter('confirmed', 'CONFIRMED')
            ->getQuery()
            ->getResult();
        
        // Group by month and year in PHP
        $grouped = [];
        foreach ($results as $result) {
            $date = $result->getCommande()->getDate();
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
            $grouped[$key]['totalRevenue'] += (float) $result->getPrixTotal();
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
}
