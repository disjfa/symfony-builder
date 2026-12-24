<?php

namespace App\Query;

use App\Entity\Board;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Request;

final class TaskQuery extends AbstractListQuery
{
    private const array VIEWS = ['kanban', 'list', 'calendar', 'all', 'archive'];

    private string $view = self::VIEWS[0];
    private \DateTimeImmutable $month;

    public function __construct(private readonly Board $board, ?Request $request = null)
    {
        $this->setMonth('');

        parent::__construct($request);
    }

    public function getRoute(): string
    {
        return 'app_board_show';
    }

    public function getBoard(): Board
    {
        return $this->board;
    }

    public function getView(): string
    {
        return $this->view;
    }

    public function setView(string $view): static
    {
        $this->view = \in_array($view, self::VIEWS, true) ? $view : self::VIEWS[0];

        return $this->setArchived('archive' === $this->view);
    }

    public function getMonth(): \DateTimeImmutable
    {
        return $this->month;
    }

    public function setMonth(string $month): static
    {
        $this->month = new \DateTimeImmutable(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month) ? $month.'-01' : 'first day of this month midnight');

        return $this;
    }

    public function toUrlParameters(): array
    {
        $month = 'calendar' === $this->view ? ['month' => $this->month->format('Y-m')] : [];

        return ['id' => $this->board->getId(), 'view' => $this->view] + $month + array_diff_key(parent::toUrlParameters(), ['archived' => null]);
    }

    protected function getSortableFields(): array
    {
        return ['swimlane', 'title', 'due_date', 'estimate', 'updated_at', 'closed_at', 'deleted_at'];
    }

    protected function readParameters(ParameterBag $parameters): void
    {
        parent::readParameters($parameters);

        $this->setView($parameters->getString('view'));
        $this->setMonth($parameters->getString('month'));
    }
}
