<?php

namespace App\Twig\Components\Board;

use App\Entity\Board;
use App\Form\BoardType;
use App\Security\Voter\BoardVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted(BoardVoter::MANAGE)]
final class Form extends AbstractController
{
    use ComponentWithFormTrait;
    use DefaultActionTrait;

    #[LiveProp(fieldName: 'entity')]
    public ?Board $board = null;

    #[LiveProp]
    public bool $isNew = true;

    public function mount(?Board $board = null): void
    {
        $this->board = $board;
        $this->isNew = null === $board;
    }

    #[LiveAction]
    public function save(EntityManagerInterface $entityManager): Response
    {
        if (!$this->isNew) {
            $this->denyAccessUnlessGranted(BoardVoter::EDIT, $this->board ?? throw $this->createNotFoundException('The board was archived while the form was open.'));
        }

        $this->submitForm();

        $board = $this->getForm()->getData();
        $entityManager->persist($board);
        $entityManager->flush();

        return $this->redirectToRoute('app_board_show', ['id' => $board->getId()], Response::HTTP_SEE_OTHER);
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->createForm(BoardType::class, $this->board ?? new Board($this->getUser()));
    }
}
