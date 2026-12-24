<?php

namespace App\Security\Voter;

use App\Entity\Product;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ProductVoter extends Voter
{
    public const string MANAGE = 'PRODUCT_MANAGE';
    public const string EDIT = 'PRODUCT_EDIT';
    public const string DELETE = 'PRODUCT_DELETE';
    public const string RESTORE = 'PRODUCT_RESTORE';
    public const string PURGE = 'PRODUCT_PURGE';

    public function __construct(private readonly AccessDecisionManagerInterface $accessDecisionManager)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MANAGE === $attribute
            || ($subject instanceof Product && \in_array($attribute, [self::EDIT, self::DELETE, self::RESTORE, self::PURGE], true));
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!$token->getUser() instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::MANAGE => true,
            self::EDIT, self::DELETE => !$subject->isDeleted(),
            self::RESTORE => $subject->isDeleted(),
            self::PURGE => $subject->isDeleted() && $this->accessDecisionManager->decide($token, ['ROLE_ADMIN']),
        };
    }
}
