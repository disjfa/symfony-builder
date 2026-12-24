<?php

namespace App\Twig\Components\Task;

use App\Entity\Board;
use App\Entity\Swimlane;
use App\Entity\Task;
use App\Form\TaskType;
use App\Repository\TaskRepository;
use App\Security\Voter\BoardVoter;
use App\Security\Voter\TaskVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted(BoardVoter::MANAGE)]
final class Form extends AbstractController
{
    use ComponentToolsTrait;
    use ComponentWithFormTrait;
    use DefaultActionTrait;

    #[LiveProp]
    public ?Board $board = null;

    #[LiveProp(fieldName: 'entity')]
    public ?Task $task = null;

    #[LiveProp]
    public ?Swimlane $swimlane = null;

    #[LiveProp]
    public ?\DateTime $dueDate = null;

    #[LiveProp]
    public bool $isNew = true;

    #[LiveProp]
    public bool $inDialog = false;

    public function mount(Board $board, ?Task $task = null, ?Swimlane $swimlane = null, ?\DateTime $dueDate = null): void
    {
        $this->board = $board;
        $this->task = $task;
        $this->swimlane = $swimlane;
        $this->dueDate = $dueDate;
        $this->isNew = null === $task;
    }

    #[PostHydrate]
    public function checkAccess(): void
    {
        $this->denyAccessUnlessGranted(BoardVoter::VIEW, $this->board ?? throw $this->createNotFoundException());

        if (!$this->isNew) {
            $this->denyAccessUnlessGranted(TaskVoter::EDIT, $this->task ?? throw $this->createNotFoundException('The task was archived while the form was open.'));
        }
    }

    #[LiveAction]
    public function save(TaskRepository $taskRepository): ?Response
    {
        $previous = $this->task?->getSwimlane();
        $this->submitForm();

        $task = $this->getForm()->getData();
        if ($previous === $task->getSwimlane()) {
            $taskRepository->save($task);
        } else {
            $taskRepository->move($task, $task->getSwimlane());
        }

        if ($this->inDialog) {
            $this->emit('taskSaved');

            return null;
        }

        return $this->redirectToRoute('app_board_show', ['id' => $this->board->getId()], Response::HTTP_SEE_OTHER);
    }

    protected function instantiateForm(): FormInterface
    {
        $task = $this->task ?? (new Task($this->swimlane ?? $this->board->getSwimlanes()->first()))->setDueDate($this->dueDate);

        return $this->createForm(TaskType::class, $task, ['board' => $this->board]);
    }
}
