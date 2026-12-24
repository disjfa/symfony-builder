<?php

namespace App\Query;

use Doctrine\ORM\QueryBuilder;
use Symfony\UX\Pagination\Pagination;
use Symfony\UX\Pagination\PaginatorInterface;

final readonly class ListPaginator
{
    public function __construct(private PaginatorInterface $paginator)
    {
    }

    public function paginate(QueryBuilder $queryBuilder, PaginatorQuery $query): Pagination
    {
        $pages = $this->paginator->query($queryBuilder)
            ->perPage($query->getPerPage())
            ->route($query->getRoute())
            ->discardQueryString()
            ->queryParameters($query->toUrlParameters());

        $pagination = $pages->paginate($query->getPage());

        if ($pagination->isOutOfRange()) {
            $pagination = $pages->total($pagination->getTotalItems())->paginate($pagination->getTotalPages());
        }

        $pagination->getItems();

        return $pagination;
    }
}
