<?php

namespace App\Entity;

use App\Repository\BoardRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\HasLifecycleCallbacks]
#[ORM\Entity(repositoryClass: BoardRepository::class)]
class Board
{
    use SoftDeletableTrait;
    use TaggableTrait;
    use TimestampableTrait;

    private const array DEFAULT_SWIMLANES = ['Backlog' => false, 'To do' => false, 'In progress' => false, 'Done' => true];

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $owner;

    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'board_member')]
    #[ORM\OrderBy(['email' => 'ASC'])]
    private Collection $members;

    #[ORM\OneToMany(targetEntity: Swimlane::class, mappedBy: 'board', cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $swimlanes;

    #[ORM\Column(options: ['default' => '[]'])]
    private array $hidden_fields = [];

    public function __construct(User $owner)
    {
        $this->owner = $owner;
        $this->members = new ArrayCollection([$owner]);
        $this->swimlanes = new ArrayCollection();

        foreach (self::DEFAULT_SWIMLANES as $name => $closed) {
            $this->addSwimlane((new Swimlane($this))->setName($name)->setClosed($closed));
        }
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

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

    public function isFieldVisible(string $field): bool
    {
        return !\in_array($field, $this->hidden_fields, true);
    }

    public function setFieldVisible(string $field, bool $visible): static
    {
        $hidden = array_diff($this->hidden_fields, [$field]);
        $this->hidden_fields = array_values($visible ? $hidden : [...$hidden, $field]);

        return $this;
    }

    public function getOwner(): User
    {
        return $this->owner;
    }

    public function isOwner(User $user): bool
    {
        return $this->owner->getUserIdentifier() === $user->getUserIdentifier();
    }

    public function getMembers(): Collection
    {
        return $this->members;
    }

    public function hasMember(User $user): bool
    {
        return $this->members->exists(static fn (int $key, User $member): bool => $member->getUserIdentifier() === $user->getUserIdentifier());
    }

    public function addMember(User $user): static
    {
        if (!$this->hasMember($user)) {
            $this->members->add($user);
        }

        return $this;
    }

    public function removeMember(User $user): static
    {
        if (!$this->isOwner($user)) {
            $this->members->removeElement($user);
        }

        return $this;
    }

    public function getSwimlanes(): Collection
    {
        return $this->swimlanes;
    }

    public function addSwimlane(Swimlane $swimlane): static
    {
        $last = $this->swimlanes->last();
        $swimlane->setPosition($last ? $last->getPosition() + 1 : 0);
        $this->swimlanes->add($swimlane);

        return $this;
    }

    public function removeSwimlane(Swimlane $swimlane): static
    {
        $this->swimlanes->removeElement($swimlane);

        return $this;
    }

    public function findSwimlane(Uuid $id): ?Swimlane
    {
        return $this->swimlanes->findFirst(static fn (int $key, Swimlane $swimlane): bool => $id->equals($swimlane->getId()));
    }

    public function findFirstSwimlane(bool $closed): ?Swimlane
    {
        return $this->swimlanes->findFirst(static fn (int $key, Swimlane $swimlane): bool => $closed === $swimlane->isClosed());
    }
}
