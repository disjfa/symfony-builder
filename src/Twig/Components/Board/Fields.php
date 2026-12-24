<?php

namespace App\Twig\Components\Board;

use App\Entity\Board;
use App\Security\Voter\BoardVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted(BoardVoter::MANAGE)]
final class Fields extends AbstractController
{
    use DefaultActionTrait;

    private const array LABELS = [
        'description' => 'Description',
        'startDate' => 'Start date',
        'dueDate' => 'Due date',
        'estimate' => 'Estimate',
        'tags' => 'Tags',
    ];

    #[LiveProp]
    public ?Board $board = null;

    #[PostHydrate]
    public function checkAccess(): void
    {
        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $this->board ?? throw $this->createNotFoundException());
    }

    #[LiveAction]
    public function toggle(#[LiveArg] string $field, EntityManagerInterface $entityManager): void
    {
        if (isset(self::LABELS[$field])) {
            $this->board->setFieldVisible($field, !$this->board->isFieldVisible($field));
            $entityManager->flush();
        }
    }

    public function getLabels(): array
    {
        return self::LABELS;
    }
}
