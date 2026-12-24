<?php

namespace App\Event;

use App\Calendar\CalendarEvent;
use App\Entity\Board;
use App\Entity\User;
use App\Query\CalendarQuery;

final class CalendarLoadEvent
{
    private array $calendarEvents = [];

    public function __construct(
        private readonly CalendarQuery $query,
        private readonly User $user,
        private readonly ?Board $board = null,
    ) {
    }

    public function getQuery(): CalendarQuery
    {
        return $this->query;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getBoard(): ?Board
    {
        return $this->board;
    }

    public function getCalendarEvents(): array
    {
        return $this->calendarEvents;
    }

    public function addCalendarEvent(CalendarEvent $calendarEvent): static
    {
        $this->calendarEvents[] = $calendarEvent;

        return $this;
    }
}
