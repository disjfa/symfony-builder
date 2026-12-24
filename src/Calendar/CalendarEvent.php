<?php

namespace App\Calendar;

use Symfony\Component\Serializer\Attribute\Groups;

final class CalendarEvent
{
    public const string GROUP = 'calendar';

    private ?string $id = null;
    private \DateTimeInterface $lastDay;
    private ?string $url = null;
    private bool $editable = false;
    private bool $overdue = false;
    private bool $closed = false;

    public function __construct(private readonly string $title, private readonly \DateTimeInterface $firstDay)
    {
        $this->lastDay = $firstDay;
    }

    #[Groups(self::GROUP)]
    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(string $id): static
    {
        $this->id = $id;

        return $this;
    }

    #[Groups(self::GROUP)]
    public function getTitle(): string
    {
        return $this->title;
    }

    #[Groups(self::GROUP)]
    public function getStart(): string
    {
        return $this->firstDay->format('Y-m-d');
    }

    #[Groups(self::GROUP)]
    public function getEnd(): string
    {
        return \DateTimeImmutable::createFromInterface($this->lastDay)->modify('+1 day')->format('Y-m-d');
    }

    #[Groups(self::GROUP)]
    public function isAllDay(): bool
    {
        return true;
    }

    #[Groups(self::GROUP)]
    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    #[Groups(self::GROUP)]
    public function isEditable(): bool
    {
        return $this->editable;
    }

    public function setEditable(bool $editable): static
    {
        $this->editable = $editable;

        return $this;
    }

    #[Groups(self::GROUP)]
    public function getClassName(): string
    {
        return $this->closed ? 'calendar-event calendar-event-closed' : 'calendar-event';
    }

    #[Groups(self::GROUP)]
    public function getColor(): ?string
    {
        return $this->overdue ? 'var(--danger-bg)' : null;
    }

    #[Groups(self::GROUP)]
    public function getContrastColor(): ?string
    {
        return $this->overdue ? 'var(--danger-contrast)' : null;
    }

    public function setLastDay(\DateTimeInterface $lastDay): static
    {
        $this->lastDay = $lastDay;

        return $this;
    }

    public function setOverdue(bool $overdue): static
    {
        $this->overdue = $overdue;

        return $this;
    }

    public function setClosed(bool $closed): static
    {
        $this->closed = $closed;

        return $this;
    }
}
