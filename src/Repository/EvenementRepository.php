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
     * Recherche les Ã©vÃ©nements par mot-clÃ© (titre, description, lieu ou catÃ©gorie)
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
     * Récupère toutes les catégories distinctes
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