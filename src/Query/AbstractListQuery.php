<?php

namespace App\Query;

use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Request;

abstract class AbstractListQuery implements PaginatorQuery
{
    private const int MAX_SEARCH_LENGTH = 100;
    private const int MAX_TAGS = 10;
    private const int MAX_PAGE = 1000;
    private const int MAX_PER_PAGE = 100;

    private bool $archived = false;
    private string $search = '';
    private string $sort;
    private string $direction = 'asc';
    private array $tags = [];
    private int $page = 1;
    private int $perPage = 20;

    public function __construct(?Request $request = null)
    {
        $this->setSort('');

        if (null === $request) {
            return;
        }

        $parameters = $request->query->all();
        $this->readParameters(new ParameterBag(array_filter($parameters, is_string(...))));
        $this->setTags((array) ($parameters['tags'] ?? []));
    }

    abstract protected function getSortableFields(): array;

    protected function readParameters(ParameterBag $parameters): void
    {
        $this
            ->setArchived(filter_var($parameters->getString('archived'), \FILTER_VALIDATE_BOOL))
            ->setSearch($parameters->getString('search'))
            ->setSort($parameters->getString('sort'))
            ->setDirection($parameters->getString('direction'))
            ->setPage((int) $parameters->getString('page'));
    }

    public function isArchived(): bool
    {
        return $this->archived;
    }

    public function setArchived(bool $archived): static
    {
        $this->archived = $archived;

        return $this;
    }

    public function getSearch(): string
    {
        return $this->search;
    }

    public function setSearch(string $search): static
    {
        $this->search = mb_substr(trim($search), 0, self::MAX_SEARCH_LENGTH);

        return $this;
    }

    public function getSort(): string
    {
        return $this->sort;
    }

    public function setSort(string $sort): static
    {
        $fields = $this->getSortableFields();
        $this->sort = \in_array($sort, $fields, true) ? $sort : $fields[0];

        return $this;
    }

    public function getDirection(): string
    {
        return $this->direction;
    }

    public function setDirection(string $direction): static
    {
        $this->direction = 'desc' === $direction ? 'desc' : 'asc';

        return $this;
    }

    public function getTags(): array
    {
        return $this->tags;
    }

    public function setTags(array $tags): static
    {
        $this->tags = \array_slice(array_values(array_unique(array_filter($tags, is_string(...)))), 0, self::MAX_TAGS);

        return $this;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function setPage(int $page): static
    {
        $this->page = max(1, min($page, self::MAX_PAGE));

        return $this;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function setPerPage(int $perPage): static
    {
        $this->perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return $this;
    }

    public function toUrlParameters(): array
    {
        return [
            'archived' => (int) $this->archived,
            'search' => $this->search,
            'sort' => $this->sort,
            'direction' => $this->direction,
            'tags' => $this->tags,
        ];
    }
}
