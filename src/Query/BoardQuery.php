<?php

namespace App\Query;

final class BoardQuery extends AbstractListQuery
{
    public function getRoute(): string
    {
        return 'app_board_index';
    }

    protected function getSortableFields(): array
    {
        return ['name', 'description', 'created_at', 'updated_at', 'deleted_at'];
    }
}
