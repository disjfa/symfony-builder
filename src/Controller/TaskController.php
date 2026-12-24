<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\Task;
use App\Security\Voter\BoardVoter;
use App\Security\Voter\TaskVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/board/{board}/task')]
#[IsGranted(BoardVoter::VIEW, 'board', statusCode: Response::HTTP_NOT_FOUND)]
final class TaskController extends AbstractController
{
    #[Route('/new', name: 'app_task_new', methods: ['GET'])]
    public function new(Request $request, Board $board): Response
    {
        $swimlane = $request->query->all()['swimlane'] ?? null;

        return $this->render('task/new.html.twig', [
            'board' => $board,
            'swimlane' => \is_string($swimlane) && Uuid::isValid($swimlane) ? $board->findSwimlane(Uuid::fromString($swimlane)) : null,
        ]);
    }

    #[Route('/{task}', name: 'app_task_show', methods: ['GET'])]
    public function show(Board $board, Task $task): Response
    {
        $this->checkTask($board, $task, TaskVoter::VIEW);

        return $this->render('task/show.html.twig', ['board' => $board, 'task' => $task]);
    }

    #[Route('/{task}/edit', name: 'app_task_edit', methods: ['GET'])]
    public function edit(Board $board, Task $task): Response
    {
        $this->checkTask($board, $task, TaskVoter::EDIT);

        return $this->render('task/edit.html.twig', ['board' => $board, 'task' => $task]);
    }

    #[Route('/{task}', name: 'app_task_delete', methods: ['POST'])]
    public function delete(Request $request, Board $board, Task $task, EntityManagerInterface $entityManager): Response
    {
        $this->checkTask($board, $task, TaskVoter::DELETE);

        if ($this->isCsrfTokenValid('delete'.$task->getId(), $request->getPayload()->getString('_token'))) {
            $task->setDeletedAt(new \DateTime());
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_board_show', ['id' => $board->getId()], Response::HTTP_SEE_OTHER);
    }

    private function checkTask(Board $board, Task $task, string $attribute): void
    {
        if ($task->getBoard() !== $board || !$this->isGranted($attribute, $task)) {
            throw $this->createNotFoundException();
        }
    }
}
