<?php

namespace App\Repository;

use App\Entity\Board;
use App\Entity\User;
use App\Query\BoardQuery;
use App\Query\ListPaginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\Pagination\Pagination;

class BoardRepository extends ServiceEntityRepository
{
    use WithDeletedTrait;

    public function __construct(ManagerRegistry $registry, private readonly ListPaginator $paginator)
    {
        parent::__construct($registry, Board::class);
    }

    public function paginate(BoardQuery $query, User $member): Pagination
    {
        $paginate = fn (): Pagination => $this->paginator->paginate($this->createListQueryBuilder($query, $member), $query);

        return $query->isArchived() ? $this->withDeleted($paginate) : $paginate();
    }

    public function findDeleted(Uuid $id): ?Board
    {
        $board = $this->withDeleted(fn (): ?Board => $this->findOneBy(['id' => $id]));

        return $board?->isDeleted() ? $board : null;
    }

    public function purge(Board $board): void
    {
        $this->withDeleted(function () use ($board): void {
            $board->getMembers()->clear();
            $board->getTags()->clear();
            $this->getEntityManager()->remove($board);
            $this->getEntityManager()->flush();
        });
    }

    private function createListQueryBuilder(BoardQuery $query, User $member): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('board')
            ->andWhere(':member MEMBER OF board.members')
            ->setParameter('member', $member->getId(), UuidType::NAME)
            ->leftJoin('board.tags', 'displayed_tag')
            ->addSelect('displayed_tag')
            ->andWhere($query->isArchived() ? 'board.deleted_at IS NOT NULL' : 'board.deleted_at IS NULL')
            ->orderBy('board.'.$query->getSort(), $query->getDirection())
            ->addOrderBy('board.id', 'ASC');

        if ('' !== $query->getSearch()) {
            $queryBuilder
                ->andWhere("LOWER(board.name) LIKE :search ESCAPE '!' OR LOWER(board.description) LIKE :search ESCAPE '!'")
                ->setParameter('search', '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($query->getSearch())).'%');
        }

        foreach ($query->getTags() as $i => $slug) {
            $required = 'required_tag'.$i;
            $queryBuilder
                ->innerJoin('board.tags', $required, Join::WITH, "$required.slug = :$required")
                ->setParameter($required, $slug);
        }

        return $queryBuilder;
    }
}
