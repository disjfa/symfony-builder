<?php

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\LoginLink\LoginLinkHandlerInterface;

#[AsCommand(name: 'app:login-link', description: 'Print a login link for an email address, and create the user if needed')]
final readonly class LoginLinkCommand
{
    public function __construct(
        private UserRepository $userRepository,
        #[Autowire(service: 'security.authenticator.login_link_handler.main')]
        private LoginLinkHandlerInterface $loginLinkHandler,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('The email address of the user')] string $email): int
    {
        if (false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            $io->error(\sprintf('"%s" is not a valid email address.', $email));

            return Command::INVALID;
        }

        $io->writeln($this->loginLinkHandler->createLoginLink($this->userRepository->findOrCreate($email))->getUrl());

        return Command::SUCCESS;
    }
}
