<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

trait SoftDeletableTrait
{
    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    public function getDeletedAt(): ?\DateTime
    {
        return $this->deleted_at;
    }

    public function isDeleted(): bool
    {
        return null !== $this->deleted_at;
    }

    public function setDeletedAt(?\DateTime $deleted_at): static
    {
        $this->deleted_at = $deleted_at;

        return $this;
    }
}
