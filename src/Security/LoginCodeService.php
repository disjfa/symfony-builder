<?php

namespace App\Security;

use App\Entity\LoginCode;
use App\Entity\User;
use App\Repository\LoginCodeRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class LoginCodeService
{
    public function __construct(
        private LoginCodeRepository $loginCodes,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function issue(User $user, \DateTimeImmutable $expiresAt): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $this->loginCodes->deleteForUser($user);
        $this->entityManager->persist(new LoginCode($user, password_hash($code, PASSWORD_DEFAULT), $expiresAt));
        $this->entityManager->flush();

        return $code;
    }

    public function consume(string $email, string $code): ?LoginCode
    {
        $loginCode = $this->loginCodes->findValidForEmail($email, new \DateTimeImmutable());
        if (null === $loginCode || !password_verify($code, $loginCode->getCodeHash())) {
            return null;
        }

        if (!$this->loginCodes->consume($loginCode, new \DateTimeImmutable())) {
            return null;
        }

        return $loginCode;
    }
}
