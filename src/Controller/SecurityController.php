<?php

namespace App\Controller;

use App\Form\LoginCodeType;
use App\Form\LoginType;
use App\Form\Model\LoginCodeRequest;
use App\Form\Model\LoginRequest;
use App\Repository\UserRepository;
use App\Security\LoginCodeService;
use App\Security\LoginLinkMailer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\LoginLink\LoginLinkHandlerInterface;

final class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(
        Request $request,
        UserRepository $users,
        LoginLinkMailer $loginLinkMailer,
        AuthenticationUtils $authenticationUtils,
        #[Target('login_link_email')] RateLimiterFactoryInterface $emailLimiter,
        #[Target('login_link_ip')] RateLimiterFactoryInterface $ipLimiter,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $login = new LoginRequest();
        $form = $this->createForm(LoginType::class, $login);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = mb_strtolower(trim($login->getEmail()));
            if (!$this->isWithinLimits($request, $email, $ipLimiter, $emailLimiter)) {
                $form->addError(new FormError('Too many login requests. Please try again in a few minutes.'));

                return $this->render('security/login.html.twig', ['form' => $form], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
            }

            $loginLinkMailer->send($users->findOrCreate($email));
            $request->getSession()->set('login_code_email', $email);

            return $this->redirectToRoute('app_login_sent');
        }

        return $this->render('security/login.html.twig', [
            'form' => $form,
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/login/sent', name: 'app_login_sent', methods: ['GET'])]
    public function sent(Request $request): Response
    {
        if (!$request->getSession()->has('login_code_email')) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/login_sent.html.twig', [
            'form' => $this->createForm(LoginCodeType::class, new LoginCodeRequest()),
        ]);
    }

    #[Route('/login/code', name: 'app_login_code', methods: ['POST'])]
    public function verifyCode(
        Request $request,
        LoginCodeService $loginCodeService,
        LoginLinkHandlerInterface $loginLinkHandler,
        #[Target('login_code_email')] RateLimiterFactoryInterface $emailLimiter,
        #[Target('login_code_ip')] RateLimiterFactoryInterface $ipLimiter,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $email = $request->getSession()->get('login_code_email');
        if (!\is_string($email) || '' === $email) {
            return $this->redirectToRoute('app_login');
        }

        $loginCode = new LoginCodeRequest();
        $form = $this->createForm(LoginCodeType::class, $loginCode);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$this->isWithinLimits($request, $email, $ipLimiter, $emailLimiter)) {
                $form->addError(new FormError('Too many code attempts. Please try again in a few minutes.'));

                return $this->render('security/login_sent.html.twig', ['form' => $form], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
            }

            $code = $loginCodeService->consume($email, $loginCode->getCode());
            if (null === $code) {
                $form->addError(new FormError('That code is invalid or has expired.'));

                return $this->render('security/login_sent.html.twig', ['form' => $form], new Response(status: Response::HTTP_BAD_REQUEST));
            }

            $remainingLifetime = $code->getExpiresAt()->getTimestamp() - time();
            $loginLink = $loginLinkHandler->createLoginLink($code->getUser(), lifetime: max(1, $remainingLifetime));
            $request->getSession()->remove('login_code_email');

            return $this->redirect($loginLink->getUrl());
        }

        return $this->render('security/login_sent.html.twig', ['form' => $form], new Response(status: Response::HTTP_BAD_REQUEST));
    }

    #[Route('/login/check', name: 'app_login_check', methods: ['GET', 'POST'])]
    public function check(Request $request): Response
    {
        return $this->render('security/login_check.html.twig', [
            'expires' => $request->query->getString('expires'),
            'user' => $request->query->getString('user'),
            'hash' => $request->query->getString('hash'),
        ]);
    }

    private function isWithinLimits(Request $request, string $email, RateLimiterFactoryInterface $ipLimiter, RateLimiterFactoryInterface $emailLimiter): bool
    {
        return $ipLimiter->create($request->getClientIp())->consume()->isAccepted()
            && $emailLimiter->create($email)->consume()->isAccepted();
    }
}
