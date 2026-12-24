<?php

namespace App\Query;

final class ProductQuery extends AbstractListQuery
{
    public function getRoute(): string
    {
        return 'app_product_index';
    }

    protected function getSortableFields(): array
    {
        return ['name', 'content', 'created_at', 'updated_at', 'deleted_at'];
    }
}
