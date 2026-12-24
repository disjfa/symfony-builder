<?php

namespace App\EventListener;

use App\Calendar\CalendarEvent;
use App\Entity\Task;
use App\Event\CalendarLoadEvent;
use App\Repository\TaskRepository;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener]
final readonly class TaskCalendarListener
{
    public function __construct(private TaskRepository $taskRepository, private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function __invoke(CalendarLoadEvent $event): void
    {
        if (null !== $board = $event->getBoard()) {
            foreach ($this->taskRepository->findForBoardCalendar($board, $event->getQuery()) as $task) {
                $firstDay = $task->getStartDate() ?? $task->getDueDate();
                $event->addCalendarEvent($this->createEvent($task, $task->getTitle(), $firstDay, 'app_task_edit')
                    ->setLastDay($task->getDueDate() ?? $firstDay)
                    ->setEditable(true));
            }

            return;
        }

        foreach ($this->taskRepository->findDue($event->getUser(), $event->getQuery()) as $task) {
            $event->addCalendarEvent($this->createEvent($task, $task->getBoard()->getName().': '.$task->getTitle(), $task->getDueDate(), 'app_task_show'));
        }
    }

    private function createEvent(Task $task, string $title, \DateTimeInterface $firstDay, string $route): CalendarEvent
    {
        return (new CalendarEvent($title, $firstDay))
            ->setId((string) $task->getId())
            ->setUrl($this->urlGenerator->generate($route, ['board' => $task->getBoard()->getId(), 'task' => $task->getId()]))
            ->setOverdue($task->isOverdue())
            ->setClosed($task->isClosed());
    }
}
