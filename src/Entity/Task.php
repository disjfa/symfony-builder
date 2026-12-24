<?php

namespace App\Entity;

use App\Repository\TaskRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\HasLifecycleCallbacks]
#[ORM\Entity(repositoryClass: TaskRepository::class)]
class Task
{
    use SoftDeletableTrait;
    use TaggableTrait;
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(inversedBy: 'tasks')]
    #[ORM\JoinColumn(nullable: false)]
    private Swimlane $swimlane;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $closed_at = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $start_date = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Assert\GreaterThanOrEqual(propertyPath: 'startDate', message: 'The due date must be on or after the start date.')]
    private ?\DateTime $due_date = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    #[Assert\LessThan(10000)]
    private ?float $estimate = null;

    public function __construct(Swimlane $swimlane)
    {
        $this->setSwimlane($swimlane);
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getBoard(): Board
    {
        return $this->swimlane->getBoard();
    }

    public function getSwimlane(): Swimlane
    {
        return $this->swimlane;
    }

    public function setSwimlane(Swimlane $swimlane): static
    {
        $this->swimlane = $swimlane;
        $this->closed_at = $swimlane->isClosed() ? $this->closed_at ?? new \DateTime() : null;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getClosedAt(): ?\DateTime
    {
        return $this->closed_at;
    }

    public function setClosedAt(?\DateTime $closed_at): static
    {
        $this->closed_at = $closed_at;

        return $this;
    }

    public function getStartDate(): ?\DateTime
    {
        return $this->start_date;
    }

    public function setStartDate(?\DateTime $start_date): static
    {
        $this->start_date = $start_date;

        return $this;
    }

    public function getDueDate(): ?\DateTime
    {
        return $this->due_date;
    }

    public function setDueDate(?\DateTime $due_date): static
    {
        $this->due_date = $due_date;

        return $this;
    }

    public function reschedule(\DateTime $start, \DateTime $end): static
    {
        $isPeriod = $start < $end || (null !== $this->start_date && null !== $this->due_date);
        if ($isPeriod || null !== $this->start_date) {
            $this->start_date = $start;
        }
        if ($isPeriod || null === $this->start_date) {
            $this->due_date = $end;
        }

        return $this;
    }

    public function getEstimate(): ?float
    {
        return $this->estimate;
    }

    public function setEstimate(?float $estimate): static
    {
        $this->estimate = $estimate;

        return $this;
    }

    public function isOverdue(): bool
    {
        return !$this->isClosed() && null !== $this->due_date && $this->due_date < new \DateTime('today');
    }

    public function isClosed(): bool
    {
        return null !== $this->closed_at;
    }
}
