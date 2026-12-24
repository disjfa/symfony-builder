<?php

namespace App\Tests\Twig\Components\Task;

use App\Entity\Board;
use App\Entity\Swimlane;
use App\Entity\Tag;
use App\Entity\Task;
use App\Entity\User;
use App\Repository\TaskRepository;
use App\Tests\ResetDatabaseTrait;
use App\Twig\Components\Task\Index;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

final class IndexTest extends KernelTestCase
{
    use InteractsWithLiveComponents;
    use ResetDatabaseTrait;

    private EntityManagerInterface $entityManager;
    private User $owner;
    private User $member;
    private Board $board;

    protected function setUp(): void
    {
        $this->entityManager = $this->resetDatabase();
        $this->owner = $this->createUser($this->entityManager);
        $this->member = new User('robin@example.com');
        $this->board = (new Board($this->owner))->setName('House')->addMember($this->member);
        $this->entityManager->persist($this->member);
        $this->entityManager->persist($this->board);
        $this->entityManager->flush();
    }

    public function testANewTaskGoesToTheEndOfTheFirstSwimlane(): void
    {
        $component = $this->open();
        $component->set('newTask', ' Paint ')->call('add');
        $component->set('newTask', 'Clean')->call('add');
        $component->set('newTask', '  ')->call('add');

        self::assertSame(['Backlog' => ['Paint', 'Clean'], 'To do' => [], 'In progress' => [], 'Done' => []], $this->kanban($component));
        self::assertSame('', $component->render()->crawler()->filter('[data-model="norender|newTask"]')->attr('value'));
    }

    public function testMoveATaskWithinAndBetweenSwimlanes(): void
    {
        $a = $this->task('A');
        $b = $this->task('B');
        $c = $this->task('C');
        $component = $this->open();

        $component->call('move', ['id' => $c, 'list' => $this->lane('Backlog'), 'before' => $a]);
        self::assertSame(['C', 'A', 'B'], $this->kanban($component)['Backlog']);

        $component->call('move', ['id' => $c, 'list' => $this->lane('Backlog'), 'before' => $b]);
        self::assertSame(['A', 'C', 'B'], $this->kanban($component)['Backlog']);

        $component->call('move', ['id' => $a, 'list' => $this->lane('To do')]);
        $component->call('move', ['id' => $b, 'list' => $this->lane('To do'), 'before' => $a]);
        self::assertSame(['Backlog' => ['C'], 'To do' => ['B', 'A'], 'In progress' => [], 'Done' => []], $this->kanban($component));
    }

    public function testAClosedSwimlaneClosesTheTask(): void
    {
        $id = $this->task('A');
        $component = $this->open();

        $component->call('move', ['id' => $id, 'list' => $this->lane('Done')]);
        self::assertTrue($this->find($id)->isClosed());

        $component->call('toggle', ['id' => $id]);
        self::assertSame(['A'], $this->kanban($component)['Backlog']);
        self::assertFalse($this->find($id)->isClosed());

        $component->call('toggle', ['id' => $id]);
        self::assertSame(['A'], $this->kanban($component)['Done']);
    }

    public function testTasksThatWereClosedEarlierAreOnlyInTheViewAll(): void
    {
        $this->task('Open for a month');
        $this->find($this->task('Closed yesterday', 'Done'))->setClosedAt(new \DateTime('-1 day'));
        $this->find($this->task('Closed last month', 'Done'))->setClosedAt(new \DateTime('-1 month'));
        $this->entityManager->flush();
        $component = $this->open();

        self::assertSame(['Open for a month'], $this->kanban($component)['Backlog']);
        self::assertSame(['Closed yesterday'], $this->kanban($component)['Done']);
        self::assertSame(['Open for a month', 'Closed yesterday'], $this->rows($this->view($component, 'list')));

        self::assertSame(['Open for a month', 'Closed yesterday', 'Closed last month'], $this->rows($this->view($component, 'all')));
        self::assertSame(['Closed last month'], $this->rows($component->set('search', 'closed last')));
    }

    public function testSearchAndTagsWorkInBothViews(): void
    {
        $this->find($this->task('Paint'))->setDescription('Blue wall')->addTag(new Tag('Home', 'home'));
        $this->task('Clean');
        $this->entityManager->flush();
        $component = $this->open();

        self::assertSame(['Paint'], $this->kanban($component->set('search', 'WALL'))['Backlog']);
        self::assertSame(['Paint'], $this->kanban($component->set('search', '')->set('tags', ['home']))['Backlog']);
        self::assertSame(['Paint'], $this->rows($this->view($component, 'list')));
    }

    public function testDueDates(): void
    {
        $this->task('No date');
        $this->find($this->task('Tomorrow'))->setDueDate(new \DateTime('tomorrow'));
        $this->find($this->task('Today'))->setDueDate(new \DateTime('today'));
        $this->find($this->task('Yesterday'))->setDueDate(new \DateTime('yesterday'))->setEstimate(1.5);
        $this->find($this->task('Closed', 'Done'))->setDueDate(new \DateTime('-1 month'));
        $this->entityManager->flush();
        $component = $this->open();

        $cards = $component->render()->crawler()->filter('.card')->reduce(static fn ($card) => str_contains($card->text(), 'Overdue'));
        self::assertCount(1, $cards);
        self::assertStringContainsString('1.5 h', $cards->text());

        $component->call('show', ['view' => 'list', 'sort' => 'due_date', 'direction' => 'asc']);
        self::assertSame(['Closed', 'Yesterday', 'Today', 'Tomorrow', 'No date'], $this->rows($component));
        $component->call('show', ['view' => 'list', 'sort' => 'due_date', 'direction' => 'desc']);
        self::assertSame(['Tomorrow', 'Today', 'Yesterday', 'Closed', 'No date'], $this->rows($component));
    }

    public function testTheCalendarLoadsItsEventsWithTheFilters(): void
    {
        $component = $this->view($this->open(), 'calendar')->call('showMonth', ['month' => '2026-02'])->set('search', 'long')->set('tags', ['home']);
        $calendar = $component->render()->crawler()->filter('#task-calendar');

        self::assertSame('2026-02', $calendar->attr('data-calendar-month-value'));
        self::assertSame('/api/board/'.$this->board->getId().'/calendar?search=long&tags%5B0%5D=home', $calendar->attr('data-calendar-url-value'));
    }

    public function testDragOnTheCalendarChangesTheDates(): void
    {
        $due = $this->task('Due');
        $this->schedule($due, null, '2026-02-10');
        $start = $this->task('Start');
        $this->schedule($start, '2026-02-10', null);
        $component = $this->view($this->open(), 'calendar');

        foreach ([$due, $start] as $id) {
            $component->call('reschedule', ['id' => $id, 'start' => '2026-02-12', 'end' => '2026-02-12']);
        }
        self::assertSame([null, '2026-02-12'], $this->dates($due));
        self::assertSame(['2026-02-12', null], $this->dates($start));

        $component->call('reschedule', ['id' => $due, 'start' => '2026-02-12', 'end' => '2026-02-14']);
        self::assertSame(['2026-02-12', '2026-02-14'], $this->dates($due));

        $component->call('reschedule', ['id' => $due, 'start' => '2026-02-13', 'end' => '2026-02-13']);
        self::assertSame(['2026-02-13', '2026-02-13'], $this->dates($due));

        $component->call('reschedule', ['id' => $due, 'start' => '2026-02-20', 'end' => '2026-02-01']);
        $component->call('reschedule', ['id' => $due, 'start' => 'x', 'end' => '2026-02-01']);
        self::assertSame(['2026-02-13', '2026-02-13'], $this->dates($due));
    }

    public function testADayOnTheCalendarOpensTheFormWithThatDate(): void
    {
        $component = $this->view($this->open(), 'calendar')->call('openForm', ['date' => '2026-02-10']);

        self::assertSame('2026-02-10', $component->render()->crawler()->filter('[name="task[dueDate]"]')->attr('value'));
    }

    public function testTheBoardDecidesWhichFieldsAreOnTheCards(): void
    {
        $this->find($this->task('Paint'))->setDescription('Blue wall')->setStartDate(new \DateTime('2026-02-03'))->setDueDate(new \DateTime('2026-02-04'))->setEstimate(1.5)->addTag(new Tag('Home', 'home'));
        $this->entityManager->flush();
        $component = $this->open();
        $visible = static fn (string $selector): array => array_map(static fn (string $text): bool => str_contains($component->refresh()->render()->crawler()->filter($selector)->text(), $text), ['Blue wall', '2026-02-03', '2026-02-04', '1.5 h', 'Home']);
        self::assertSame([true, true, true, true, true], $visible('.card-body'));

        $this->entityManager->getConnection()->executeStatement('UPDATE board SET hidden_fields = ?', ['["description","startDate","dueDate","estimate","tags"]']);
        $this->entityManager->clear();
        self::assertSame([false, false, false, false, false], $visible('.card-body'));

        $this->view($component, 'list');
        self::assertSame([false, false, true, true, true], $visible('table'));
    }

    public function testTheListHasPages(): void
    {
        foreach (range(1, 21) as $i) {
            $this->task(\sprintf('Task %02d', $i));
        }
        $component = $this->view($this->open(), 'list');

        self::assertCount(20, $this->rows($component));
        self::assertStringStartsWith('/board/'.$this->board->getId().'?', $component->render()->crawler()->filter('.pagination a')->last()->attr('href'));
        self::assertSame(['Task 21'], $this->rows($component->call('goToPage', ['page' => 2])));
    }

    public function testDeleteRestoreAndPurge(): void
    {
        $id = $this->task('Paint');
        $member = $this->open($this->member)->call('delete', ['id' => $id]);
        self::assertSame([], $this->kanban($member)['Backlog']);
        self::assertSame(['Paint'], $this->rows($this->view($member, 'archive')));
        self::assertCount(0, $member->render()->crawler()->filter('[data-live-action-param="purge"]'));

        $member->call('restore', ['id' => $id]);
        self::assertSame(['Paint'], $this->kanban($this->view($member, 'kanban'))['Backlog']);

        $member->call('delete', ['id' => $id]);
        $this->open()->call('purge', ['id' => $id])->render();
        self::assertSame(0, (int) $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM task'));
    }

    public function testTheFormOpensInADialog(): void
    {
        $id = $this->task('Paint');
        $component = $this->open();
        self::assertCount(0, $component->render()->crawler()->filter('#task-form form'));
        $title = $component->render()->crawler()->filter('.card a.text-break');
        self::assertSame(['openForm', $id], [$title->attr('data-live-action-param'), $title->attr('data-live-task-param')]);

        $dialog = $component->call('openForm', ['task' => $id])->render()->crawler()->filter('#task-form');
        self::assertSame('Paint', $dialog->filter('input[name="task[title]"]')->attr('value'));

        $dialog = $component->call('openForm', ['swimlane' => $this->lane('Done')])->render()->crawler()->filter('#task-form');
        self::assertSame(['New task', ''], [$dialog->filter('h2')->text(), (string) $dialog->filter('input[name="task[title]"]')->attr('value')]);
        self::assertSame('Done', $dialog->filter('option[selected]')->text());
    }

    public function testAMemberDoesNotDeletePermanently(): void
    {
        $id = $this->task('Paint');
        $component = $this->open($this->member)->call('delete', ['id' => $id]);

        $this->expectException(AccessDeniedException::class);
        $component->call('purge', ['id' => $id])->render();
    }

    public function testAStrangerCannotUseTheBoard(): void
    {
        $stranger = new User('alex@example.com');
        $this->entityManager->persist($stranger);
        $this->entityManager->flush();

        $this->expectException(AccessDeniedException::class);
        $this->open($stranger)->set('newTask', 'x')->call('add')->render();
    }

    public function testATaskOfAnotherBoardIsIgnored(): void
    {
        $other = (new Board($this->owner))->setName('Other');
        $task = (new Task($other->getSwimlanes()->first()))->setTitle('Other task');
        $this->entityManager->persist($other);
        $this->entityManager->persist($task);
        $this->entityManager->flush();
        $id = (string) $task->getId();

        $component = $this->open($this->member);
        $component->call('move', ['id' => $id, 'list' => $this->lane('Done')])->call('delete', ['id' => $id])->render();

        $task = $this->find($id);
        self::assertSame('Backlog', $task->getSwimlane()->getName());
        self::assertFalse($task->isDeleted());
    }

    public function testAnArchivedBoardIsGone(): void
    {
        $component = $this->open();
        $component->render();
        $this->entityManager->getConnection()->executeStatement("UPDATE board SET deleted_at = '2026-01-01 00:00:00'");
        $this->entityManager->clear();

        $this->expectException(NotFoundHttpException::class);
        $component->set('newTask', 'x')->call('add')->render();
    }

    private function open(?User $user = null): TestLiveComponent
    {
        return $this->createLiveComponent(Index::class, ['board' => $this->board])->actingAs($user ?? $this->owner);
    }

    private function view(TestLiveComponent $component, string $view): TestLiveComponent
    {
        return $component->call('show', ['view' => $view, 'sort' => 'swimlane', 'direction' => 'asc']);
    }

    private function task(string $title, string $swimlane = 'Backlog'): string
    {
        $lane = $this->swimlane($swimlane);
        $task = (new Task($lane))->setTitle($title);
        self::getContainer()->get(TaskRepository::class)->move($task, $lane);

        return (string) $task->getId();
    }

    private function schedule(string $id, ?string $start, ?string $due): void
    {
        $this->find($id)
            ->setStartDate(null === $start ? null : new \DateTime($start))
            ->setDueDate(null === $due ? null : new \DateTime($due));
        self::getContainer()->get(EntityManagerInterface::class)->flush();
    }

    private function dates(string $id): array
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $task = $entityManager->getRepository(Task::class)->find($id);

        return [$task->getStartDate()?->format('Y-m-d'), $task->getDueDate()?->format('Y-m-d')];
    }

    private function find(string $id): Task
    {
        return self::getContainer()->get(EntityManagerInterface::class)->getRepository(Task::class)->find($id);
    }

    private function swimlane(string $name): Swimlane
    {
        return $this->board->getSwimlanes()->findFirst(static fn (int $key, Swimlane $swimlane): bool => $name === $swimlane->getName());
    }

    private function lane(string $name): string
    {
        return (string) $this->swimlane($name)->getId();
    }

    private function kanban(TestLiveComponent $component): array
    {
        $lanes = [];
        foreach ($component->render()->crawler()->filter('.kanban-swimlane')->each(static fn ($lane) => $lane) as $lane) {
            $lanes[trim($lane->filter('h2')->getNode(0)->firstChild->textContent)] = $lane->filter('.card-body a.text-break')->each(static fn ($link) => $link->text());
        }

        return $lanes;
    }

    private function rows(TestLiveComponent $component): array
    {
        return $component->render()->crawler()->filter('tbody tr[id]')->each(static fn ($row) => $row->filter('td')->reduce(static fn ($cell) => '' !== $cell->text())->first()->text());
    }
}
