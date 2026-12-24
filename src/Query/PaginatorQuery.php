<?php

namespace App\Query;

interface PaginatorQuery
{
    public function getPage(): int;

    public function getPerPage(): int;

    public function getRoute(): string;

    public function toUrlParameters(): array;
}
