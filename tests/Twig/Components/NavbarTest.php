<?php

namespace App\Tests\Twig\Components;

use App\Tests\ResetDatabaseTrait;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class NavbarTest extends WebTestCase
{
    use ResetDatabaseTrait;

    public function testShowsOnlyTheLinksThatTheUserCanOpen(): void
    {
        $client = self::createClient();
        $entityManager = $this->resetDatabase();
        $labels = static fn (): array => $client->getCrawler()->filter('.navbar a.nav-link')->each(static fn ($link) => $link->text());

        $client->request('GET', '/home');
        self::assertSame(['Home', 'Log in'], $labels());

        $client->loginUser($this->createUser($entityManager));
        $client->request('GET', '/home');
        self::assertSame(['Home', 'Boards', 'Products', 'Log out'], $labels());
    }

    #[TestWith(['/home', 'Home'])]
    #[TestWith(['/board', 'Boards'])]
    #[TestWith(['/product', 'Products'])]
    #[TestWith(['/product/new', 'Products'])]
    public function testMarksTheCurrentSection(string $url, string $label): void
    {
        $client = self::createClient();
        $client->loginUser($this->createUser($this->resetDatabase()));
        $client->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertSame([$label], $client->getCrawler()->filter('.navbar a.active[aria-current=page]')->each(static fn ($link) => $link->text()));
    }
}
