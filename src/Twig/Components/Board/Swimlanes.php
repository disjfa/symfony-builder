<?php

namespace App\Twig\Components\Board;

use App\Entity\Board;
use App\Entity\Swimlane;
use App\Repository\SwimlaneRepository;
use App\Security\Voter\BoardVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsLiveComponent]
#[IsGranted(BoardVoter::MANAGE)]
final class Swimlanes extends AbstractController
{
    use DefaultActionTrait;

    private const int MAX_NAME_LENGTH = 100;

    #[LiveProp]
    public ?Board $board = null;

    #[LiveProp(writable: true)]
    public array $names = [];

    #[LiveProp(writable: true)]
    public string $newName = '';

    public function __construct(
        private readonly SwimlaneRepository $swimlaneRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[PostHydrate]
    public function checkAccess(): void
    {
        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $this->board ?? throw $this->createNotFoundException());
    }

    #[PostMount]
    #[PreReRender]
    public function loadNames(): void
    {
        $this->names = [];
        foreach ($this->board->getSwimlanes() as $swimlane) {
            $this->names[(string) $swimlane->getId()] = $swimlane->getName();
        }
    }

    #[LiveAction]
    public function rename(): void
    {
        foreach ($this->board->getSwimlanes() as $swimlane) {
            $name = $this->clean($this->names[(string) $swimlane->getId()] ?? '');
            if ('' !== $name) {
                $swimlane->setName($name);
            }
        }

        $this->entityManager->flush();
    }

    #[LiveAction]
    public function add(): void
    {
        $name = $this->clean($this->newName);
        if ('' === $name) {
            return;
        }

        $this->board->addSwimlane((new Swimlane($this->board))->setName($name));
        $this->entityManager->flush();
        $this->newName = '';
    }

    #[LiveAction]
    public function toggleClosed(#[LiveArg] Uuid $id): void
    {
        if (null !== $swimlane = $this->board->findSwimlane($id)) {
            $this->swimlaneRepository->setClosed($swimlane, !$swimlane->isClosed());
        }
    }

    #[LiveAction]
    public function move(#[LiveArg] Uuid $id, #[LiveArg] ?Uuid $before = null): void
    {
        if (null !== $swimlane = $this->board->findSwimlane($id)) {
            $this->swimlaneRepository->move($swimlane, null === $before ? null : $this->board->findSwimlane($before));
        }
    }

    #[LiveAction]
    public function delete(#[LiveArg] Uuid $id): void
    {
        $swimlane = $this->board->findSwimlane($id);
        $target = null === $swimlane ? null : $this->getTarget($swimlane);

        if (null !== $target) {
            $this->swimlaneRepository->remove($swimlane, $target);
        }
    }

    public function getTarget(Swimlane $swimlane): ?Swimlane
    {
        return $this->board->getSwimlanes()->findFirst(static fn (int $key, Swimlane $other): bool => $other !== $swimlane);
    }

    private function clean(mixed $name): string
    {
        return \is_string($name) ? mb_substr(trim($name), 0, self::MAX_NAME_LENGTH) : '';
    }
}
