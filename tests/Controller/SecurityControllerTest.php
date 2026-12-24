<?php

namespace App\Tests\Controller;

use App\Entity\LoginCode;
use App\Entity\User;
use App\Repository\LoginCodeRepository;
use App\Tests\ResetDatabaseTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;

final class SecurityControllerTest extends WebTestCase
{
    use ResetDatabaseTrait;

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $limits = static::getContainer()->get('cache.rate_limiter_test');
        self::assertInstanceOf(CacheItemPoolInterface::class, $limits);
        $limits->clear();
    }

    public function testLoginLinkRequestsAreRateLimited(): void
    {
        $client = $this->client;
        $this->entityManager = $this->resetDatabase();

        for ($i = 1; $i <= 3; ++$i) {
            $client->request('GET', '/login');
            $client->submitForm('Email me a login link', ['login[email]' => 'flood@example.com']);
            self::assertResponseRedirects('/login/sent');
        }

        $client->request('GET', '/login');
        $client->submitForm('Email me a login link', ['login[email]' => 'flood@example.com']);
        self::assertResponseStatusCodeSame(429);
        self::assertSelectorTextContains('.alert', 'Too many login requests');
    }

    public function testLoginWithEmailedLink(): void
    {
        $client = $this->client;
        $this->entityManager = $this->resetDatabase();

        $client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $client->submitForm('Email me a login link', ['login[email]' => 'New.User@Example.com']);
        self::assertResponseRedirects('/login/sent');
        self::assertEmailCount(1);

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertEmailAddressContains($email, 'To', 'new.user@example.com');
        if (1 !== preg_match('#href="(http://localhost/login/check\?[^"]+)"#', (string) $email->getHtmlBody(), $match)) {
            self::fail('The email contains no login link.');
        }
        $loginUrl = html_entity_decode($match[1]);

        $client->request('GET', $loginUrl);
        self::assertSelectorExists('form[method="post"][action="/login/check"][data-controller="auto-submit"]');
        self::assertSelectorTextContains('nav', 'Log in');

        $client->submitForm('Log in');
        self::assertResponseRedirects('/home');
        $client->followRedirect();
        self::assertSelectorTextContains('nav', 'Log out');

        $client->request('GET', '/logout');
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/home');
        $client->click($client->getCrawler()->selectLink('Log out')->link());
        self::assertResponseRedirects('/home');
        $client->request('GET', '/product');
        self::assertResponseRedirects('/login');

        $client->restart();
        $client->request('GET', $loginUrl);
        $client->submitForm('Log in');
        self::assertResponseRedirects('/login');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert', 'Invalid or expired login link.');
    }

    public function testLoginReturnsToTheRequestedPage(): void
    {
        $this->entityManager = $this->resetDatabase();

        $this->client->request('GET', '/product/new');
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        $this->client->submitForm('Email me a login link', ['login[email]' => 'someone@example.com']);
        $code = $this->codeFromEmail();
        $this->client->followRedirect();
        $this->client->submitForm('Log in', ['login_code[code]' => $code]);
        $this->client->followRedirect();
        $this->client->submitForm('Log in');

        self::assertResponseRedirects('http://localhost/product/new');
    }

    public function testUnknownHostIsRejected(): void
    {
        $this->client->request('POST', '/login', ['login' => ['email' => 'victim@example.com']], server: ['HTTP_HOST' => 'evil.example']);

        self::assertResponseStatusCodeSame(400);
        self::assertEmailCount(0);
    }

    public function testTamperedLinkIsRejected(): void
    {
        $client = $this->client;
        $this->entityManager = $this->resetDatabase();
        $this->entityManager->persist(new User('someone@example.com'));
        $this->entityManager->flush();

        $client->request('GET', '/login/check?user=someone@example.com&expires=9999999999&hash=forged');
        $client->submitForm('Log in');

        self::assertResponseRedirects('/login');
        $client->request('GET', '/product');
        self::assertResponseRedirects('/login');
    }

    public function testLoginWithOneTimeCodeAndCodeCannotBeReused(): void
    {
        $client = $this->client;
        $this->entityManager = $this->resetDatabase();

        $client->request('GET', '/login');
        $client->submitForm('Email me a login link', ['login[email]' => 'code.user@example.com']);
        self::assertResponseRedirects('/login/sent');
        self::assertEmailCount(1);
        $code = $this->codeFromEmail();
        $loginCodes = static::getContainer()->get(LoginCodeRepository::class);
        self::assertInstanceOf(LoginCodeRepository::class, $loginCodes);
        $storedCode = $loginCodes->findValidForEmail('code.user@example.com', new \DateTimeImmutable());
        self::assertInstanceOf(LoginCode::class, $storedCode);
        self::assertTrue(password_verify($code, $storedCode->getCodeHash()));

        $client->request('GET', '/login/sent');
        self::assertSelectorExists('form[method="post"][action="/login/code"]');
        self::assertSelectorExists('input[name="login_code[code]"]');
        self::assertSelectorNotExists('input[name="login_code[email]"]');
        $client->submitForm('Log in', [
            'login_code[code]' => $code,
        ]);
        self::assertResponseRedirects();
        self::assertNull($loginCodes->findValidForEmail('code.user@example.com', new \DateTimeImmutable()));

        $client->followRedirect();
        self::assertSelectorExists('form[method="post"][action="/login/check"]');
        $client->submitForm('Log in');
        self::assertResponseRedirects('/home');
        $client->followRedirect();
        self::assertSelectorTextContains('nav', 'Log out');

        $client->restart();
        $client->request('GET', '/login/sent');
        self::assertResponseRedirects('/login');
    }

    public function testExpiredOneTimeCodeIsRejected(): void
    {
        $client = $this->client;
        $this->entityManager = $this->resetDatabase();

        $client->request('GET', '/login');
        $client->submitForm('Email me a login link', ['login[email]' => 'expired@example.com']);
        self::assertResponseRedirects('/login/sent');
        $code = $this->codeFromEmail();

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'expired@example.com']);
        self::assertInstanceOf(User::class, $user);
        $loginCodes = static::getContainer()->get(LoginCodeRepository::class);
        self::assertInstanceOf(LoginCodeRepository::class, $loginCodes);
        $storedCode = $loginCodes->findValidForEmail('expired@example.com', new \DateTimeImmutable());
        self::assertInstanceOf(LoginCode::class, $storedCode);
        $updated = $this->entityManager->createQueryBuilder()
            ->update(LoginCode::class, 'code')
            ->set('code.expiresAt', ':expiresAt')
            ->where('code.id = :id')
            ->setParameter('expiresAt', new \DateTimeImmutable('-1 minute'), Types::DATETIME_IMMUTABLE)
            ->setParameter('id', $storedCode->getId(), UuidType::NAME)
            ->getQuery()
            ->execute();
        self::assertSame(1, $updated);

        $client->request('GET', '/login/sent');
        $client->submitForm('Log in', [
            'login_code[code]' => $code,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        self::assertSelectorTextContains('.alert', 'invalid or has expired');
    }

    public function testOneTimeCodeAttemptsAreRateLimited(): void
    {
        $client = $this->client;
        $this->entityManager = $this->resetDatabase();

        $client->request('GET', '/login');
        $client->submitForm('Email me a login link', ['login[email]' => 'guess@example.com']);
        self::assertResponseRedirects('/login/sent');
        $code = $this->codeFromEmail();
        $wrongCode = '000000' === $code ? '000001' : '000000';

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $client->request('GET', '/login/sent');
            $client->submitForm('Log in', [
                'login_code[code]' => $wrongCode,
            ]);
            self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        }

        $client->request('GET', '/login/sent');
        $client->submitForm('Log in', [
            'login_code[code]' => $wrongCode,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_TOO_MANY_REQUESTS);
        self::assertSelectorTextContains('.alert', 'Too many code attempts');
    }

    private function codeFromEmail(): string
    {
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        if (1 !== preg_match('/<strong[^>]*>(\d{6})<\/strong>/', (string) $email->getHtmlBody(), $match)) {
            self::fail('The email contains no six-digit login code.');
        }

        return $match[1];
    }
}
