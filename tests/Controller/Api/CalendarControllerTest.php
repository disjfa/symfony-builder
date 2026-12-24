<?php

namespace App\Tests\Controller\Api;

use App\Calendar\CalendarEvent;
use App\Entity\Board;
use App\Entity\Tag;
use App\Entity\Task;
use App\Entity\User;
use App\Event\CalendarLoadEvent;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CalendarControllerTest extends WebTestCase
{
    use ResetDatabaseTrait;

    private const string FEBRUARY = '?from=2026-02-01T00:00:00%2B01:00&until=2026-03-01T00:00:00%2B01:00';

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private User $user;
    private Board $board;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = $this->resetDatabase();
        $this->user = $this->createUser($this->entityManager);
        $this->board = (new Board($this->user))->setName('House');
        $this->entityManager->persist($this->board);
    }

    public function testReturnsTheTasksThatAreDueInTheRange(): void
    {
        $this->task($this->board, 'Before', '2026-01-31');
        $first = $this->task($this->board, 'First', '2026-02-01')->setStartDate(new \DateTime('2026-01-01'));
        $this->task($this->board, 'Last', '2026-02-28');
        $this->task($this->board, 'After', '2026-03-01');
        $this->task($this->board, 'Deleted', '2026-02-10')->setDeletedAt(new \DateTime());
        $this->entityManager->flush();

        $events = $this->load();

        self::assertSame(['House: First', 'House: Last'], array_column($events, 'title'));
        self::assertSame(['2026-02-01', '2026-02-02', '/board/'.$this->board->getId().'/task/'.$first->getId()], [$events[0]['start'], $events[0]['end'], $events[0]['url']]);
    }

    public function testHidesTheTasksOfOtherBoardsAndArchivedBoards(): void
    {
        $stranger = new User('alex@example.com');
        $other = (new Board($stranger))->setName('Private');
        $archived = (new Board($this->user))->setName('Archived')->setDeletedAt(new \DateTime());
        foreach ([$stranger, $other, $archived] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->task($other, 'Secret', '2026-02-10');
        $this->task($archived, 'Old', '2026-02-10');
        $this->entityManager->flush();

        self::assertSame([], $this->load());
    }

    public function testAnotherListenerAddsEvents(): void
    {
        $this->entityManager->flush();
        self::getContainer()->get('event_dispatcher')->addListener(CalendarLoadEvent::class, static function (CalendarLoadEvent $event): void {
            $event->addCalendarEvent((new CalendarEvent('Holiday', $event->getQuery()->getFrom()))->setLastDay(new \DateTimeImmutable('2026-02-07')));
        });

        self::assertEquals([['title' => 'Holiday', 'start' => '2026-02-01', 'end' => '2026-02-08', 'allDay' => true, 'editable' => false, 'className' => 'calendar-event']], $this->load());
    }

    public function testABoardShowsThePeriodsOfItsTasks(): void
    {
        $other = (new Board($this->user))->setName('Work');
        $this->entityManager->persist($other);
        $this->task($this->board, 'Due', '2026-02-10')->setDescription('Blue');
        $this->task($this->board, 'Start', '2026-02-11')->setStartDate(new \DateTime('2026-02-11'))->setDueDate(null)->addTag(new Tag('Home', 'home'));
        $this->task($this->board, 'Long', '2026-04-20')->setStartDate(new \DateTime('2026-01-05'));
        $this->task($this->board, 'Closed', '2026-02-12')->setSwimlane($this->board->findFirstSwimlane(true))->setClosedAt(new \DateTime('-1 year'));
        $this->task($this->board, 'Later', '2026-03-01');
        $this->task($this->board, 'No date', '2026-02-10')->setDueDate(null);
        $this->task($other, 'Other board', '2026-02-10');
        $this->entityManager->flush();
        $url = '/api/board/'.$this->board->getId().'/calendar';

        self::assertEqualsCanonicalizing([
            ['Due', '2026-02-10', '2026-02-11', true],
            ['Start', '2026-02-11', '2026-02-12', true],
            ['Long', '2026-01-05', '2026-04-21', true],
            ['Closed', '2026-02-12', '2026-02-13', true],
        ], array_map(static fn (array $event): array => [$event['title'], $event['start'], $event['end'], $event['editable']], $this->load($url)));
        self::assertSame(['Due'], array_column($this->load($url, '&search=blue'), 'title'));
        self::assertSame(['Start'], array_column($this->load($url, '&tags[]=home'), 'title'));
        self::assertSame(['House: Due'], array_column($this->load('/api/calendar', '&search=blue'), 'title'));
    }

    public function testOnlyMembersLoadABoard(): void
    {
        $stranger = new User('alex@example.com');
        $this->entityManager->persist($stranger);
        $this->entityManager->flush();
        $this->client->loginUser($stranger);
        $this->client->request('GET', '/api/board/'.$this->board->getId().'/calendar'.self::FEBRUARY);

        self::assertResponseStatusCodeSame(404);
    }

    public function testTheDocsShowTheAccessRulesAndNeedALogin(): void
    {
        $this->entityManager->flush();
        foreach (['/api/doc', '/api/doc.json'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/login');
        }

        $this->client->loginUser($this->user);
        $this->client->request('GET', '/api/doc');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('cdn.', $this->client->getResponse()->getContent());

        $this->client->request('GET', '/api/doc.json');
        $paths = json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['paths'];
        self::assertSame(['/api/calendar', '/api/board/{board}/calendar'], array_keys($paths));
        self::assertSame([['session' => ['IS_AUTHENTICATED', 'BOARD_VIEW']]], $paths['/api/board/{board}/calendar']['get']['security']);
    }

    #[TestWith([''])]
    #[TestWith(['?from=2026-02-01'])]
    #[TestWith(['?from=first&until=nonsense'])]
    #[TestWith(['?from[]=2026-02-01&until=2026-03-01'])]
    #[TestWith(['?from=2026-03-01&until=2026-02-01'])]
    public function testAnInvalidRangeIsNotAServerError(string $query): void
    {
        $this->client->loginUser($this->user);
        $this->client->request('GET', '/api/calendar'.$query);

        self::assertTrue($this->client->getResponse()->isClientError(), (string) $this->client->getResponse()->getStatusCode());
    }

    public function testNeedsALogin(): void
    {
        $this->client->request('GET', '/api/calendar'.self::FEBRUARY);

        self::assertResponseRedirects('/login');
    }

    private function load(string $url = '/api/calendar', string $filters = ''): array
    {
        $this->client->loginUser($this->user);
        $this->client->request('GET', $url.self::FEBRUARY.$filters);
        self::assertResponseIsSuccessful();

        return json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function task(Board $board, string $title, string $due): Task
    {
        $task = (new Task($board->getSwimlanes()->first()))->setTitle($title)->setDueDate(new \DateTime($due));
        $this->entityManager->persist($task);

        return $task;
    }
}
