<?php

namespace App\Security\Voter;

use App\Entity\Board;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class BoardVoter extends Voter
{
    public const string MANAGE = 'BOARD_MANAGE';
    public const string VIEW = 'BOARD_VIEW';
    public const string EDIT = 'BOARD_EDIT';
    public const string DELETE = 'BOARD_DELETE';
    public const string RESTORE = 'BOARD_RESTORE';
    public const string PURGE = 'BOARD_PURGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MANAGE === $attribute
            || ($subject instanceof Board && \in_array($attribute, [self::VIEW, self::EDIT, self::DELETE, self::RESTORE, self::PURGE], true));
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::MANAGE => true,
            self::VIEW => !$subject->isDeleted() && $subject->hasMember($user),
            self::EDIT, self::DELETE => !$subject->isDeleted() && $subject->isOwner($user),
            self::RESTORE, self::PURGE => $subject->isDeleted() && $subject->isOwner($user),
        };
    }
}
