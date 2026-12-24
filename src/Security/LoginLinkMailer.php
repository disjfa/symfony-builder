<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Security\Http\LoginLink\LoginLinkHandlerInterface;

final readonly class LoginLinkMailer
{
    public function __construct(
        private LoginLinkHandlerInterface $loginLinkHandler,
        private MailerInterface $mailer,
        private LoginCodeService $loginCodeService,
        #[Autowire(env: 'MAILER_FROM')]
        private string $from,
    ) {
    }

    public function send(User $user): void
    {
        $loginLink = $this->loginLinkHandler->createLoginLink($user);
        $loginCode = $this->loginCodeService->issue($user, $loginLink->getExpiresAt());

        $this->mailer->send(
            new TemplatedEmail()
                ->from(Address::create($this->from))
                ->to($user->getEmail())
                ->subject('Your login link and code')
                ->htmlTemplate('emails/login_link.html.twig')
                ->context([
                    'login_url' => $loginLink->getUrl(),
                    'login_code' => $loginCode,
                    'expires_at' => $loginLink->getExpiresAt(),
                ]),
        );
    }
}
