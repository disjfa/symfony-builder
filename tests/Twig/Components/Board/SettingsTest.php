<?php

namespace App\Tests\Twig\Components\Board;

use App\Entity\Board;
use App\Entity\Swimlane;
use App\Entity\Task;
use App\Entity\User;
use App\Tests\ResetDatabaseTrait;
use App\Twig\Components\Board\Fields;
use App\Twig\Components\Board\Form;
use App\Twig\Components\Board\Index;
use App\Twig\Components\Board\Members;
use App\Twig\Components\Board\Swimlanes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class SettingsTest extends KernelTestCase
{
    use InteractsWithLiveComponents;
    use ResetDatabaseTrait;

    private EntityManagerInterface $entityManager;
    private User $owner;
    private Board $board;

    protected function setUp(): void
    {
        $this->entityManager = $this->resetDatabase();
        $this->owner = $this->createUser($this->entityManager);
        $this->board = (new Board($this->owner))->setName('House');
        $this->entityManager->persist($this->board);
        $this->entityManager->flush();
    }

    public function testANewBoardHasSwimlanesAndItsOwner(): void
    {
        $this->createLiveComponent(Form::class)->actingAs($this->owner)->submitForm(['board' => ['name' => 'Garden']], 'save')->response();
        $this->entityManager->clear();

        $board = $this->entityManager->getRepository(Board::class)->findOneBy(['name' => 'Garden']);
        self::assertSame(['Backlog' => false, 'To do' => false, 'In progress' => false, 'Done' => true], $this->swimlanes($board));
        self::assertSame(['jamie@example.com'], $board->getMembers()->map(static fn (User $user): string => $user->getEmail())->toArray());
    }

    public function testRenameAddMoveAndClose(): void
    {
        $component = $this->createLiveComponent(Swimlanes::class, ['board' => $this->board])->actingAs($this->owner);
        [$backlog, $todo, , $done] = $this->board->getSwimlanes()->map(static fn (Swimlane $swimlane): string => (string) $swimlane->getId())->toArray();

        $component->submitForm(['names' => [$backlog => 'Ideas', $todo => ' ']], 'rename')->render();
        $component->set('newName', 'Review')->call('add')->render();
        self::assertSame(['Ideas', 'To do', 'In progress', 'Done', 'Review'], $this->names($component));

        $component->call('move', ['id' => $done]);
        self::assertSame(['Ideas', 'To do', 'In progress', 'Review', 'Done'], $this->names($component));
        $component->call('move', ['id' => $done, 'before' => $backlog]);
        self::assertSame(['Done', 'Ideas', 'To do', 'In progress', 'Review'], $this->names($component));

        $component->call('toggleClosed', ['id' => $backlog])->render();
        $this->entityManager->clear();
        self::assertSame(['Done' => true, 'Ideas' => true, 'To do' => false, 'In progress' => false, 'Review' => false], $this->swimlanes($this->entityManager->find(Board::class, $this->board->getId())));
    }

    public function testClosingASwimlaneClosesItsTasks(): void
    {
        $lane = $this->board->getSwimlanes()->first();
        $this->entityManager->persist((new Task($lane))->setTitle('Paint'));
        $this->entityManager->flush();
        $component = $this->createLiveComponent(Swimlanes::class, ['board' => $this->board])->actingAs($this->owner);

        $component->call('toggleClosed', ['id' => (string) $lane->getId()])->render();
        self::assertNotNull($this->entityManager->getConnection()->fetchOne('SELECT closed_at FROM task'));

        $component->call('toggleClosed', ['id' => (string) $lane->getId()])->render();
        self::assertNull($this->entityManager->getConnection()->fetchOne('SELECT closed_at FROM task'));
    }

    public function testDeletingASwimlaneKeepsItsTasks(): void
    {
        $lanes = $this->board->getSwimlanes()->toArray();
        $this->entityManager->persist((new Task($lanes[0]))->setTitle('Paint'));
        $this->entityManager->persist((new Task($lanes[0]))->setTitle('Archived')->setDeletedAt(new \DateTime()));
        $this->entityManager->flush();
        $component = $this->createLiveComponent(Swimlanes::class, ['board' => $this->board])->actingAs($this->owner);

        foreach ($lanes as $lane) {
            $component->call('delete', ['id' => (string) $lane->getId()])->render();
        }

        self::assertSame(['Done'], $this->names($component));
        self::assertSame(2, (int) $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM task JOIN swimlane ON swimlane.id = task.swimlane_id'));
    }

    public function testVisibleFields(): void
    {
        $component = $this->createLiveComponent(Fields::class, ['board' => $this->board])->actingAs($this->owner);
        $checked = static fn (): int => $component->render()->crawler()->filter('input[checked]')->count();
        self::assertSame(5, $checked());

        $component->call('toggle', ['field' => 'dueDate'])->call('toggle', ['field' => 'title']);
        self::assertSame(4, $checked());
        self::assertSame('["dueDate"]', $this->entityManager->getConnection()->fetchOne('SELECT hidden_fields FROM board'));

        $component->call('toggle', ['field' => 'dueDate']);
        self::assertSame(5, $checked());
    }

    public function testMembers(): void
    {
        $component = $this->createLiveComponent(Members::class, ['board' => $this->board])->actingAs($this->owner);
        $component->submitForm(['member' => ['email' => 'Robin@Example.com']], 'add')->render();
        $component->submitForm(['member' => ['email' => 'robin@example.com']], 'add')->render();
        self::assertSame(['jamie@example.com', 'robin@example.com'], $component->render()->crawler()->filter('li .text-break')->each(static fn ($email) => $email->text()));

        self::assertStringContainsString('gravatar.com/avatar/'.hash('sha256', 'robin@example.com'), (string) $component->render());

        $robin = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'robin@example.com']);
        foreach ([$robin, $this->owner] as $user) {
            $component->call('remove', ['id' => (string) $user->getId()]);
        }
        self::assertSame(['jamie@example.com'], $component->render()->crawler()->filter('li .text-break')->each(static fn ($email) => $email->text()));
    }

    public function testAMemberCannotChangeTheSettings(): void
    {
        $member = new User('robin@example.com');
        $this->board->addMember($member);
        $this->entityManager->persist($member);
        $this->entityManager->flush();
        $id = (string) $this->board->getSwimlanes()->first()->getId();

        foreach ([[Swimlanes::class, static fn ($component) => $component->submitForm(['names' => [$id => 'Hacked']], 'rename')], [Swimlanes::class, static fn ($component) => $component->call('toggleClosed', ['id' => $id])], [Fields::class, static fn ($component) => $component->call('toggle', ['field' => 'tags'])], [Members::class, static fn ($component) => $component->call('remove', ['id' => $id])]] as [$class, $change]) {
            try {
                $change($this->createLiveComponent($class, ['board' => $this->board])->actingAs($member))->render();
                self::fail('A member changed the settings with '.$class);
            } catch (AccessDeniedException) {
            }
        }

        self::assertSame('Backlog', $this->entityManager->getConnection()->fetchOne('SELECT name FROM swimlane WHERE position = 0'));
    }

    public function testArchiveRestoreAndPurgeABoard(): void
    {
        $task = (new Task($this->board->getSwimlanes()->first()))->setTitle('Archived')->setDeletedAt(new \DateTime());
        $this->entityManager->persist($task);
        $this->entityManager->flush();
        $this->entityManager->clear();
        $id = (string) $this->board->getId();
        $component = $this->createLiveComponent(Index::class)->actingAs($this->owner);

        $component->call('delete', ['id' => $id]);
        self::assertStringContainsString('No boards found.', (string) $component->render());
        $component->call('restore', ['id' => $id]);
        self::assertStringContainsString('House', (string) $component->render());

        $component->call('delete', ['id' => $id])->call('purge', ['id' => $id])->render();
        foreach (['board', 'swimlane', 'task', 'board_member'] as $table) {
            self::assertSame(0, (int) $this->entityManager->getConnection()->fetchOne("SELECT COUNT(*) FROM $table"), $table);
        }
    }

    private function names($component): array
    {
        return $component->render()->crawler()->filter('li input[data-model]')->each(static fn ($input) => $input->attr('value'));
    }

    private function swimlanes(Board $board): array
    {
        $swimlanes = [];
        foreach ($board->getSwimlanes() as $swimlane) {
            $swimlanes[$swimlane->getName()] = $swimlane->isClosed();
        }

        return $swimlanes;
    }
}
