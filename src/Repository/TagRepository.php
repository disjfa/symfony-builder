<?php

namespace App\Repository;

use App\Entity\Board;
use App\Entity\Product;
use App\Entity\Tag;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;

class TagRepository extends ServiceEntityRepository
{
    use WithDeletedTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tag::class);
    }

    public function findVisible(User $user): array
    {
        return $this->withDeleted(fn (): array => $this->createVisibleQueryBuilder($user)->getQuery()->getResult());
    }

    public function findForTasks(Board $board): array
    {
        return $this->withDeleted(fn (): array => $this->createQueryBuilder('tag')
            ->andWhere(\sprintf('EXISTS (SELECT task.id FROM %s task JOIN task.swimlane swimlane JOIN task.tags task_tag WHERE task_tag = tag AND swimlane.board = :board)', Task::class))
            ->setParameter('board', $board->getId(), UuidType::NAME)
            ->orderBy('tag.name', 'ASC')
            ->getQuery()
            ->getResult());
    }

    public function createVisibleQueryBuilder(User $user): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('tag');

        return $queryBuilder
            ->andWhere($queryBuilder->expr()->orX(
                \sprintf('EXISTS (SELECT product.id FROM %s product JOIN product.tags product_tag WHERE product_tag = tag)', Product::class),
                \sprintf('EXISTS (SELECT board.id FROM %s board JOIN board.tags board_tag JOIN board.members board_member WHERE board_tag = tag AND board_member = :user)', Board::class),
                \sprintf('EXISTS (SELECT task.id FROM %s task JOIN task.tags task_tag JOIN task.swimlane swimlane JOIN swimlane.board task_board JOIN task_board.members task_member WHERE task_tag = tag AND task_member = :user)', Task::class),
            ))
            ->setParameter('user', $user->getId(), UuidType::NAME)
            ->orderBy('tag.name', 'ASC');
    }
}
