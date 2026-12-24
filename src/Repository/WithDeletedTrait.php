<?php

namespace App\Repository;

trait WithDeletedTrait
{
    private function withDeleted(callable $query): mixed
    {
        $filters = $this->getEntityManager()->getFilters();
        $filters->suspend('soft_delete');

        try {
            return $query();
        } finally {
            $filters->restore('soft_delete');
        }
    }
}
