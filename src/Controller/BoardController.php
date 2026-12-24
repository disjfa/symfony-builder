<?php

namespace App\Controller;

use App\Entity\Board;
use App\Security\Voter\BoardVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/board')]
#[IsGranted(BoardVoter::MANAGE)]
final class BoardController extends AbstractController
{
    #[Route(name: 'app_board_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('board/index.html.twig');
    }

    #[Route('/new', name: 'app_board_new', methods: ['GET'])]
    public function new(): Response
    {
        return $this->render('board/new.html.twig');
    }

    #[Route('/{id}', name: 'app_board_show', methods: ['GET'])]
    #[IsGranted(BoardVoter::VIEW, 'board', statusCode: Response::HTTP_NOT_FOUND)]
    public function show(Board $board): Response
    {
        return $this->render('board/show.html.twig', [
            'board' => $board,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_board_edit', methods: ['GET'])]
    #[IsGranted(BoardVoter::EDIT, 'board', statusCode: Response::HTTP_NOT_FOUND)]
    public function edit(Board $board): Response
    {
        return $this->render('board/edit.html.twig', [
            'board' => $board,
        ]);
    }

    #[Route('/{id}', name: 'app_board_delete', methods: ['POST'])]
    #[IsGranted(BoardVoter::DELETE, 'board', statusCode: Response::HTTP_NOT_FOUND)]
    public function delete(Request $request, Board $board, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$board->getId(), $request->getPayload()->getString('_token'))) {
            $board->setDeletedAt(new \DateTime());
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_board_index', [], Response::HTTP_SEE_OTHER);
    }
}
