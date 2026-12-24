<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:user:make-admin', description: 'Give a user the admin role')]
final readonly class MakeAdminCommand
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('The email address of the user')] string $email): int
    {
        $user = $this->userRepository->findOneBy(['email' => mb_strtolower(trim($email))]);
        if (null === $user) {
            $io->error(\sprintf('There is no user with the email address "%s".', $email));

            return Command::FAILURE;
        }

        $user->setRoles(array_values(array_unique([...$user->getRoles(), 'ROLE_ADMIN'])));
        $this->entityManager->flush();
        $io->success(\sprintf('%s is now an admin.', $user->getEmail()));

        return Command::SUCCESS;
    }
}
