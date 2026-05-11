<?php

namespace App\Repository;

use App\Entity\Pack;
use App\Entity\Sponsor;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Sponsor>
 */
class SponsorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Sponsor::class);
    }

    public function detachPack(Pack $pack): int
    {
        return $this->createQueryBuilder('s')
            ->update()
            ->set('s.pack', 'NULL')
            ->where('s.pack = :pack')
            ->setParameter('pack', $pack)
            ->getQuery()
            ->execute();
    }

    public function clearMissingPackReferences(): int
    {
        $connection = $this->getEntityManager()->getConnection();
        $platform = $connection->getDatabasePlatform();
        $sponsorTable = $platform->quoteIdentifier('sponsor');
        $packTable = $platform->quoteIdentifier('pack');
        $packIdColumn = $platform->quoteIdentifier('pack_id');
        $idColumn = $platform->quoteIdentifier('id');

        return $connection->executeStatement(sprintf(
            'UPDATE %s SET %s = NULL WHERE %s IS NOT NULL AND %s NOT IN (SELECT %s FROM %s)',
            $sponsorTable,
            $packIdColumn,
            $packIdColumn,
            $packIdColumn,
            $idColumn,
            $packTable
        ));
    }

    /**
     * @return array<int, array{
     *     sponsorId: int,
     *     sponsorName: string,
     *     status: string,
     *     createdAt: \DateTimeImmutable|null,
     *     packName: string|null,
     *     price: float|null,
     *     eventTitle: string|null,
     *     eventDate: \DateTimeInterface|null
     * }>
     */
    public function findSponsorshipRowsForUser(User $user): array
    {
        return $this->createQueryBuilder('s')
            ->select(
                's.id AS sponsorId',
                's.nom AS sponsorName',
                's.status AS status',
                's.date_creation AS createdAt',
                'p.nom AS packName',
                'p.montant AS price',
                'e.titre AS eventTitle',
                'e.dateEvenement AS eventDate'
            )
            ->leftJoin('s.pack', 'p')
            ->leftJoin('p.evenement', 'e')
            ->andWhere('s.user = :user')
            ->setParameter('user', $user)
            ->orderBy('s.date_creation', 'DESC')
            ->addOrderBy('s.id', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    //    /**
    //     * @return Sponsor[] Returns an array of Sponsor objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('s.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Sponsor
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
