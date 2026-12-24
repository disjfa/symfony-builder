<?php

namespace App\Autocomplete;

use App\Entity\Tag;
use App\Entity\User;
use App\Repository\TagRepository;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\UX\Autocomplete\EntityAutocompleterInterface;

#[AutoconfigureTag('ux.entity_autocompleter', ['alias' => self::ALIAS])]
final readonly class TagAutocompleter implements EntityAutocompleterInterface
{
    public const string ALIAS = 'tag';

    public function __construct(private SluggerInterface $slugger, private Security $security)
    {
    }

    public function getEntityClass(): string
    {
        return Tag::class;
    }

    public function createFilteredQueryBuilder(EntityRepository $repository, string $query): QueryBuilder
    {
        $user = $this->security->getUser();
        \assert($user instanceof User && $repository instanceof TagRepository);

        return $repository->createVisibleQueryBuilder($user)
            ->andWhere('tag.slug LIKE :slug')
            ->setParameter('slug', '%'.$this->slugger->slug($query)->lower().'%');
    }

    public function getLabel(object $entity): string
    {
        return $entity->getName();
    }

    public function getValue(object $entity): string
    {
        return $entity->getName();
    }

    public function getAttributes(object $entity): array
    {
        return [];
    }

    public function isGranted(Security $security): bool
    {
        return $security->isGranted('IS_AUTHENTICATED');
    }

    public function getGroupBy(): mixed
    {
        return null;
    }
}
