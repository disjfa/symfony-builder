<?php

namespace App\Repository;

use App\Entity\LoginCode;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;

final class LoginCodeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LoginCode::class);
    }

    public function deleteForUser(User $user): void
    {
        $this->createQueryBuilder('code')
            ->delete()
            ->where('code.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();
    }

    public function findValidForEmail(string $email, \DateTimeImmutable $now): ?LoginCode
    {
        $result = $this->createQueryBuilder('code')
            ->innerJoin('code.user', 'user')
            ->addSelect('user')
            ->where('user.email = :email')
            ->andWhere('code.expiresAt > :now')
            ->setParameter('email', $email)
            ->setParameter('now', $now)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $result instanceof LoginCode ? $result : null;
    }

    public function consume(LoginCode $code, \DateTimeImmutable $now): bool
    {
        return 1 === $this->createQueryBuilder('code')
            ->delete()
            ->where('code.id = :id')
            ->andWhere('code.expiresAt > :now')
            ->setParameter('id', $code->getId(), UuidType::NAME)
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();
    }
}
