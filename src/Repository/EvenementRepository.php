<?php

namespace App\Repository;

use App\Entity\Evenement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Evenement>
 */
class EvenementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Evenement::class);
    }

    /**
     * Recherche les evenements par mot-cle (titre, description, lieu ou categorie)
     * @return Evenement[]
     */
    public function findBySearch(string $value): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.titre LIKE :val')
            ->orWhere('e.description LIKE :val')
            ->orWhere('e.lieu LIKE :val')
            ->orWhere('e.categorie LIKE :val')
            ->setParameter('val', '%' . $value . '%')
            ->orderBy('e.date', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recupere toutes les categories distinctes
     * @return string[]
     */
    public function findAllCategories(): array
    {
        $results = $this->createQueryBuilder('e')
            ->select('DISTINCT e.categorie')
            ->getQuery()
            ->getScalarResult();

        return array_column($results, 'categorie');
    }
}
