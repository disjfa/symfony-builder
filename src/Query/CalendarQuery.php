<?php

namespace App\Query;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CalendarQuery
{
    public function __construct(
        private \DateTimeImmutable $from,
        #[Assert\GreaterThan(propertyPath: 'from')]
        private \DateTimeImmutable $until,
        #[Assert\Length(max: 100)]
        private string $search = '',
        #[Assert\Count(max: 10)]
        #[Assert\All([new Assert\Type('string')])]
        #[OA\Property(type: 'array', items: new OA\Items(type: 'string'))]
        private array $tags = [],
    ) {
    }

    public function getFrom(): \DateTimeImmutable
    {
        return $this->from;
    }

    public function getUntil(): \DateTimeImmutable
    {
        return $this->until;
    }

    public function getSearch(): string
    {
        return $this->search;
    }

    public function getTags(): array
    {
        return $this->tags;
    }
}
