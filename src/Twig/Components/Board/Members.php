<?php

namespace App\Twig\Components\Board;

use App\Entity\Board;
use App\Entity\User;
use App\Form\MemberType;
use App\Repository\UserRepository;
use App\Security\Voter\BoardVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted(BoardVoter::MANAGE)]
final class Members extends AbstractController
{
    use ComponentWithFormTrait;
    use DefaultActionTrait;

    #[LiveProp]
    public ?Board $board = null;

    #[PostHydrate]
    public function checkAccess(): void
    {
        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $this->board ?? throw $this->createNotFoundException());
    }

    #[LiveAction]
    public function add(UserRepository $userRepository, EntityManagerInterface $entityManager): void
    {
        $this->submitForm();

        $this->board->addMember($userRepository->findOrCreate($this->getForm()->getData()->getEmail()));
        $entityManager->flush();
        $this->isValidated = false;
        $this->validatedFields = [];
        $this->resetForm();
    }

    #[LiveAction]
    public function remove(#[LiveArg] Uuid $id, EntityManagerInterface $entityManager): void
    {
        $member = $this->board->getMembers()->findFirst(static fn (int $key, User $user): bool => $id->equals($user->getId()));

        if (null !== $member) {
            $this->board->removeMember($member);
            $entityManager->flush();
        }
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->createForm(MemberType::class);
    }
}
