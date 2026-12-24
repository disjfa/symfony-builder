<?php

namespace App\Tests\Twig\Components\Task;

use App\Entity\Board;
use App\Entity\Swimlane;
use App\Entity\Task;
use App\Tests\ResetDatabaseTrait;
use App\Twig\Components\Task\Form;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class FormTest extends KernelTestCase
{
    use InteractsWithLiveComponents;
    use ResetDatabaseTrait;

    public function testCreateATaskInASwimlane(): void
    {
        $entityManager = $this->resetDatabase();
        $user = $this->createUser($entityManager);
        $board = (new Board($user))->setName('House');
        $entityManager->persist($board);
        $entityManager->flush();
        $done = $board->getSwimlanes()->last();

        $form = $this->createLiveComponent(Form::class, ['board' => $board, 'swimlane' => $done])->actingAs($user);
        $response = $form->submitForm(['task' => ['title' => 'Paint', 'description' => 'Blue', 'swimlane' => (string) $done->getId(), 'tags' => 'Home']], 'save')->response();
        self::assertTrue($response->isRedirect('/board/'.$board->getId()));

        $task = $entityManager->getRepository(Task::class)->findOneBy(['title' => 'Paint']);
        self::assertSame(['Done', true, 1], [$task->getSwimlane()->getName(), $task->isClosed(), $task->getTags()->count()]);
    }

    public function testEditMovesTheTaskToAnotherSwimlane(): void
    {
        $entityManager = $this->resetDatabase();
        $user = $this->createUser($entityManager);
        $board = (new Board($user))->setName('House');
        $task = (new Task($board->getSwimlanes()->last()))->setTitle('Paint');
        $entityManager->persist($board);
        $entityManager->persist($task);
        $entityManager->flush();
        $backlog = $board->getSwimlanes()->first();

        $this->createLiveComponent(Form::class, ['board' => $board, 'task' => $task])->actingAs($user)
            ->submitForm(['task' => ['title' => 'Paint again', 'swimlane' => (string) $backlog->getId(), 'tags' => '']], 'save')->response();
        $entityManager->clear();

        $tasks = $entityManager->getRepository(Task::class)->findAll();
        self::assertCount(1, $tasks);
        self::assertSame(['Paint again', 'Backlog', false], [$tasks[0]->getTitle(), $tasks[0]->getSwimlane()->getName(), $tasks[0]->isClosed()]);
    }

    public function testInADialogItTellsTheBoardInsteadOfRedirecting(): void
    {
        $entityManager = $this->resetDatabase();
        $user = $this->createUser($entityManager);
        $board = (new Board($user))->setName('House');
        $entityManager->persist($board);
        $entityManager->flush();

        $form = $this->createLiveComponent(Form::class, ['board' => $board, 'inDialog' => true])->actingAs($user);
        $form->submitForm(['task' => ['title' => 'Paint', 'swimlane' => (string) $board->getSwimlanes()->first()->getId()]], 'save');

        self::assertTrue($form->response()->isSuccessful());
        self::assertNotNull($form->getEmittedEvent($form->render(), 'taskSaved'));
        self::assertCount(1, $entityManager->getRepository(Task::class)->findAll());
    }

    public function testDatesAndEstimate(): void
    {
        $entityManager = $this->resetDatabase();
        $user = $this->createUser($entityManager);
        $board = (new Board($user))->setName('House');
        $entityManager->persist($board);
        $entityManager->flush();
        $values = ['title' => 'Paint', 'swimlane' => (string) $board->getSwimlanes()->first()->getId(), 'startDate' => '2026-02-10', 'dueDate' => '2026-02-09', 'estimate' => '-1'];
        $form = $this->createLiveComponent(Form::class, ['board' => $board])->actingAs($user);

        try {
            $form->submitForm(['task' => $values], 'save')->render();
            self::fail('The form accepted a due date before the start date.');
        } catch (UnprocessableEntityHttpException $exception) {
            self::assertStringContainsString('The due date must be on or after the start date.', $exception->getMessage());
            self::assertStringContainsString('task.estimate', $exception->getMessage());
        }

        $form->submitForm(['task' => ['dueDate' => '2026-02-10', 'estimate' => '1.5'] + $values], 'save')->response();
        $task = $entityManager->getRepository(Task::class)->findOneBy(['title' => 'Paint']);
        self::assertSame(['2026-02-10', '2026-02-10', 1.5], [$task->getStartDate()->format('Y-m-d'), $task->getDueDate()->format('Y-m-d'), $task->getEstimate()]);
    }

    public function testOnlyOffersSwimlanesOfTheBoard(): void
    {
        $entityManager = $this->resetDatabase();
        $user = $this->createUser($entityManager);
        $board = (new Board($user))->setName('House');
        $other = (new Board($user))->setName('Other');
        $entityManager->persist($board);
        $entityManager->persist($other);
        $entityManager->flush();

        $options = $this->createLiveComponent(Form::class, ['board' => $board])->actingAs($user)->render()->crawler()->filter('select option')->each(static fn ($option) => $option->attr('value'));

        self::assertSame($board->getSwimlanes()->map(static fn (Swimlane $swimlane): string => (string) $swimlane->getId())->toArray(), $options);
    }
}
