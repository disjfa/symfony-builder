<?php

namespace App\Tests\Controller;

use App\Entity\Board;
use App\Entity\Product;
use App\Entity\Swimlane;
use App\Entity\Task;
use App\Entity\User;
use App\Tests\ResetDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

final class HomeControllerTest extends WebTestCase
{
    use ResetDatabaseTrait;

    public function testAVisitorSeesNoDashboard(): void
    {
        $client = self::createClient();
        $this->resetDatabase();
        $client->request('GET', '/home');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.card');
        self::assertSelectorExists('main a[href="/login"]');
    }

    public function testTheDashboardCountsOnlyTheTasksOfTheUser(): void
    {
        $client = self::createClient();
        $entityManager = $this->resetDatabase();
        $user = $this->createUser($entityManager);
        $stranger = new User('alex@example.com');
        $house = (new Board($user))->setName('House');
        $garden = (new Board($user))->setName('Garden');
        $private = (new Board($stranger))->setName('Private');
        $done = $house->findFirstSwimlane(true);
        $monday = new \DateTime('monday this week');
        $entities = [
            $stranger, $house, $garden, $private,
            (new Product())->setName('Chair'),
            $this->task($house->getSwimlanes()->first(), '-1 day'),
            $this->task($house->getSwimlanes()->first(), 'today'),
            $this->task($garden->getSwimlanes()->first(), '+7 days'),
            $this->task($private->getSwimlanes()->first(), '-1 day'),
            $this->task($done, '-1 day')->setClosedAt(clone $monday),
            $this->task($done, '-1 day')->setClosedAt((clone $monday)->modify('-7 weeks')),
            $this->task($done, '-1 day')->setClosedAt((clone $monday)->modify('-7 weeks -1 second')),
        ];
        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();

        $client->loginUser($user);
        $crawler = $client->request('GET', '/home');

        self::assertResponseIsSuccessful();
        self::assertSame(['Open tasks 3', 'Overdue 1', 'Due in the next 7 days 1', 'Products 1'], $crawler->filter('#dashboard-stats div.col-6 .card-body')->each(static fn (Crawler $card): string => $card->text()));
        [$boards, $weeks] = $crawler->filter('details tbody')->each(static fn (Crawler $table): array => $table->filter('tr')->each(static fn (Crawler $row): string => implode(' ', $row->filter('td')->each(static fn (Crawler $cell): string => $cell->text()))));
        self::assertSame(['House 2', 'Garden 1'], $boards);
        self::assertCount(8, $weeks);
        self::assertSame([(clone $monday)->modify('-7 weeks')->format('j M').' 1', $monday->format('j M').' 1'], [$weeks[0], $weeks[7]]);
        self::assertSelectorCount(2, 'canvas');
        self::assertSelectorExists('[data-agenda-url-value="/api/calendar"]');
    }

    public function testANewUserSeesNoEmptyCharts(): void
    {
        $client = self::createClient();
        $client->loginUser($this->createUser($this->resetDatabase()));
        $client->request('GET', '/home');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('canvas');
        self::assertSelectorTextContains('main', 'You have no open tasks.');
    }

    private function task(Swimlane $swimlane, string $due): Task
    {
        return (new Task($swimlane))->setTitle('Paint')->setDueDate(new \DateTime($due));
    }
}
