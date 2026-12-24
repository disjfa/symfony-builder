<?php

namespace App\Repository;

use App\Entity\Swimlane;
use App\Entity\Task;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SwimlaneRepository extends ServiceEntityRepository
{
    use WithDeletedTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Swimlane::class);
    }

    public function move(Swimlane $swimlane, ?Swimlane $before): void
    {
        $swimlanes = array_values(array_filter($swimlane->getBoard()->getSwimlanes()->toArray(), static fn (Swimlane $other): bool => $other !== $swimlane));
        $index = null === $before ? false : array_search($before, $swimlanes, true);
        array_splice($swimlanes, false === $index ? \count($swimlanes) : $index, 0, [$swimlane]);

        foreach ($swimlanes as $position => $item) {
            $item->setPosition($position);
        }

        $this->getEntityManager()->flush();
        $this->getEntityManager()->refresh($swimlane->getBoard());
    }

    public function setClosed(Swimlane $swimlane, bool $closed): void
    {
        $swimlane->setClosed($closed);
        foreach ($this->findTasks($swimlane) as $task) {
            $task->setSwimlane($swimlane);
        }

        $this->getEntityManager()->flush();
    }

    public function remove(Swimlane $swimlane, Swimlane $target): void
    {
        $position = $this->getEntityManager()->getRepository(Task::class)->nextPosition($target);
        foreach ($this->findTasks($swimlane) as $task) {
            $task->setSwimlane($target)->setPosition($position++);
        }

        $this->getEntityManager()->flush();
        $swimlane->getBoard()->removeSwimlane($swimlane);
        $this->getEntityManager()->detach($swimlane);
        $this->createQueryBuilder('swimlane')->delete()->where('swimlane = :swimlane')->setParameter('swimlane', $swimlane->getId(), 'uuid')->getQuery()->execute();
    }

    private function findTasks(Swimlane $swimlane): array
    {
        return $this->withDeleted(fn (): array => $this->getEntityManager()->getRepository(Task::class)->findBy(['swimlane' => $swimlane], ['position' => 'ASC']));
    }
}
