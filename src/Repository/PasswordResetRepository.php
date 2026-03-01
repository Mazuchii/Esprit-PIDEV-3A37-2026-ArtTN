<?php

namespace App\Repository;

use App\Entity\PasswordReset;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PasswordReset>
 */
class PasswordResetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PasswordReset::class);
    }

    /**
     * Trouve un code valide pour un utilisateur donné
     */
    public function findValidCode(User $user, string $code): ?PasswordReset
    {
        return $this->createQueryBuilder('p')
            ->where('p.user = :user')
            ->andWhere('p.code = :code')
            ->andWhere('p.isUsed = false')
            ->andWhere('p.expiresAt > :now')
            ->setParameter('user', $user)
            ->setParameter('code', $code)
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Invalide TOUS les codes d'un utilisateur
     */
    public function invalidateAllForUser(User $user): void
    {
        $this->createQueryBuilder('p')
            ->update()
            ->set('p.isUsed', true)
            ->where('p.user = :user')
            ->andWhere('p.isUsed = false')
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();
    }
}