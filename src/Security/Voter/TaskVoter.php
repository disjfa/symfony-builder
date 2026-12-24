<?php

namespace App\Security\Voter;

use App\Entity\Task;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class TaskVoter extends Voter
{
    public const string VIEW = 'TASK_VIEW';
    public const string EDIT = 'TASK_EDIT';
    public const string DELETE = 'TASK_DELETE';
    public const string RESTORE = 'TASK_RESTORE';
    public const string PURGE = 'TASK_PURGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Task && \in_array($attribute, [self::VIEW, self::EDIT, self::DELETE, self::RESTORE, self::PURGE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $board = $subject->getBoard();
        if ($board->isDeleted() || !$board->hasMember($user)) {
            return false;
        }

        return match ($attribute) {
            self::VIEW, self::EDIT, self::DELETE => !$subject->isDeleted(),
            self::RESTORE => $subject->isDeleted(),
            self::PURGE => $subject->isDeleted() && $board->isOwner($user),
        };
    }
}
