<?php

namespace App\Repository;

use App\Entity\Board;
use App\Entity\Swimlane;
use App\Entity\Task;
use App\Entity\User;
use App\Query\CalendarQuery;
use App\Query\ListPaginator;
use App\Query\TaskQuery;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\Pagination\Pagination;

class TaskRepository extends ServiceEntityRepository
{
    use WithDeletedTrait;

    public function __construct(ManagerRegistry $registry, private readonly ListPaginator $paginator)
    {
        parent::__construct($registry, Task::class);
    }

    public function paginate(TaskQuery $query): Pagination
    {
        $paginate = fn (): Pagination => $this->paginator->paginate($this->createListQueryBuilder($query), $query);

        return $query->isArchived() ? $this->withDeleted($paginate) : $paginate();
    }

    public function findForKanban(TaskQuery $query): array
    {
        $tasks = [];
        foreach ($this->createListQueryBuilder($query)->getQuery()->getResult() as $task) {
            $tasks[(string) $task->getSwimlane()->getId()][] = $task;
        }

        return $tasks;
    }

    public function findForBoardCalendar(Board $board, CalendarQuery $query): array
    {
        $taskQuery = (new TaskQuery($board))
            ->setView('calendar')
            ->setSearch($query->getSearch())
            ->setTags($query->getTags());

        return $this->createListQueryBuilder($taskQuery)
            ->andWhere('COALESCE(task.due_date, task.start_date) >= :from')
            ->andWhere('COALESCE(task.start_date, task.due_date) < :until')
            ->setParameter('from', $query->getFrom(), Types::DATE_IMMUTABLE)
            ->setParameter('until', $query->getUntil(), Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getResult();
    }

    public function findDeleted(Uuid $id): ?Task
    {
        $task = $this->withDeleted(fn (): ?Task => $this->findOneBy(['id' => $id]));

        return $task?->isDeleted() ? $task : null;
    }

    public function nextPosition(Swimlane $swimlane): int
    {
        return 1 + (int) $this->withDeleted(fn (): ?int => $this->createQueryBuilder('task')
            ->select('MAX(task.position)')
            ->andWhere('task.swimlane = :swimlane')
            ->setParameter('swimlane', $swimlane->getId(), UuidType::NAME)
            ->getQuery()
            ->getSingleScalarResult());
    }

    public function move(Task $task, Swimlane $swimlane, ?Task $before = null): void
    {
        $task->setSwimlane($swimlane);

        if (null === $before || $before === $task || $before->getSwimlane() !== $swimlane) {
            $task->setPosition($this->nextPosition($swimlane));
        } else {
            $position = $before->getPosition();
            $this->withDeleted(fn (): int => $this->createQueryBuilder('task')
                ->update()
                ->set('task.position', 'task.position + 1')
                ->andWhere('task.swimlane = :swimlane')
                ->andWhere('task.position >= :position')
                ->setParameter('swimlane', $swimlane->getId(), UuidType::NAME)
                ->setParameter('position', $position)
                ->getQuery()
                ->execute());
            $task->setPosition($position);
        }

        $this->save($task);
    }

    public function save(Task $task): void
    {
        $this->getEntityManager()->persist($task);
        $this->getEntityManager()->flush();
    }

    public function findDue(User $member, CalendarQuery $query): array
    {
        $queryBuilder = $this->createMemberQueryBuilder($member)
            ->addSelect('swimlane', 'board')
            ->andWhere('task.due_date >= :from')
            ->andWhere('task.due_date < :until')
            ->setParameter('from', $query->getFrom(), Types::DATE_IMMUTABLE)
            ->setParameter('until', $query->getUntil(), Types::DATE_IMMUTABLE)
            ->orderBy('task.due_date', 'ASC')
            ->addOrderBy('task.id', 'ASC');

        return $this->addFilters($queryBuilder, $query->getSearch(), $query->getTags())->getQuery()->getResult();
    }

    public function countOpen(User $member, ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $until = null): int
    {
        $queryBuilder = $this->createMemberQueryBuilder($member)
            ->select('COUNT(task.id)')
            ->andWhere('task.closed_at IS NULL');
        if (null !== $from) {
            $queryBuilder->andWhere('task.due_date >= :from')->setParameter('from', $from, Types::DATE_IMMUTABLE);
        }
        if (null !== $until) {
            $queryBuilder->andWhere('task.due_date < :until')->setParameter('until', $until, Types::DATE_IMMUTABLE);
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function countOpenPerBoard(User $member, int $limit): array
    {
        return $this->createMemberQueryBuilder($member)
            ->select('board.name AS name', 'COUNT(task.id) AS total')
            ->andWhere('task.closed_at IS NULL')
            ->groupBy('board.id', 'board.name')
            ->orderBy('total', 'DESC')
            ->addOrderBy('board.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }

    public function findClosedDates(User $member, \DateTimeImmutable $since): array
    {
        return array_column($this->createMemberQueryBuilder($member)
            ->select('task.closed_at')
            ->andWhere('task.closed_at >= :since')
            ->setParameter('since', $since, Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->getArrayResult(), 'closed_at');
    }

    private function createMemberQueryBuilder(User $member): QueryBuilder
    {
        return $this->createQueryBuilder('task')
            ->innerJoin('task.swimlane', 'swimlane')
            ->innerJoin('swimlane.board', 'board')
            ->andWhere(':member MEMBER OF board.members')
            ->setParameter('member', $member->getId(), UuidType::NAME);
    }

    private function createListQueryBuilder(TaskQuery $query): QueryBuilder
    {
        $sort = 'swimlane' === $query->getSort() ? 'swimlane.position' : 'task.'.$query->getSort();
        $queryBuilder = $this->createQueryBuilder('task')
            ->innerJoin('task.swimlane', 'swimlane')
            ->addSelect('swimlane')
            ->leftJoin('task.tags', 'displayed_tag')
            ->addSelect('displayed_tag')
            ->andWhere('swimlane.board = :board')
            ->setParameter('board', $query->getBoard()->getId(), UuidType::NAME)
            ->andWhere($query->isArchived() ? 'task.deleted_at IS NOT NULL' : 'task.deleted_at IS NULL')
            ->addSelect(\sprintf('CASE WHEN %s IS NULL THEN 1 ELSE 0 END AS HIDDEN is_empty', $sort))
            ->orderBy('is_empty', 'ASC')
            ->addOrderBy($sort, $query->getDirection())
            ->addOrderBy('task.position', 'ASC')
            ->addOrderBy('task.id', 'ASC');

        if (!\in_array($query->getView(), ['calendar', 'all', 'archive'], true)) {
            $queryBuilder
                ->andWhere('task.closed_at IS NULL OR task.closed_at >= :since')
                ->setParameter('since', new \DateTime('-1 week'));
        }

        return $this->addFilters($queryBuilder, $query->getSearch(), $query->getTags());
    }

    private function addFilters(QueryBuilder $queryBuilder, string $search, array $tags): QueryBuilder
    {
        if ('' !== $search) {
            $queryBuilder
                ->andWhere("LOWER(task.title) LIKE :search ESCAPE '!' OR LOWER(task.description) LIKE :search ESCAPE '!'")
                ->setParameter('search', '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%');
        }

        foreach ($tags as $i => $slug) {
            $required = 'required_tag'.$i;
            $queryBuilder
                ->innerJoin('task.tags', $required, Join::WITH, "$required.slug = :$required")
                ->setParameter($required, $slug);
        }

        return $queryBuilder;
    }
}
