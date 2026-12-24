<?php

namespace App\Repository;

use App\Entity\Product;
use App\Query\ListPaginator;
use App\Query\ProductQuery;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\Pagination\Pagination;

class ProductRepository extends ServiceEntityRepository
{
    use WithDeletedTrait;

    public function __construct(ManagerRegistry $registry, private readonly ListPaginator $paginator)
    {
        parent::__construct($registry, Product::class);
    }

    public function paginate(ProductQuery $query): Pagination
    {
        $paginate = fn (): Pagination => $this->paginator->paginate($this->createListQueryBuilder($query), $query);

        return $query->isArchived() ? $this->withDeleted($paginate) : $paginate();
    }

    public function findDeleted(Uuid $id): ?Product
    {
        $product = $this->withDeleted(fn (): ?Product => $this->findOneBy(['id' => $id]));

        return $product?->isDeleted() ? $product : null;
    }

    private function createListQueryBuilder(ProductQuery $query): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('product')
            ->leftJoin('product.tags', 'displayed_tag')
            ->addSelect('displayed_tag')
            ->andWhere($query->isArchived() ? 'product.deleted_at IS NOT NULL' : 'product.deleted_at IS NULL')
            ->orderBy('product.'.$query->getSort(), $query->getDirection())
            ->addOrderBy('product.id', 'ASC');

        if ('' !== $query->getSearch()) {
            $queryBuilder
                ->andWhere("LOWER(product.name) LIKE :search ESCAPE '!' OR LOWER(product.content) LIKE :search ESCAPE '!'")
                ->setParameter('search', '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($query->getSearch())).'%');
        }

        foreach ($query->getTags() as $i => $slug) {
            $required = 'required_tag'.$i;
            $queryBuilder
                ->innerJoin('product.tags', $required, Join::WITH, "$required.slug = :$required")
                ->setParameter($required, $slug);
        }

        return $queryBuilder;
    }
}
