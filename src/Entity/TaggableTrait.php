<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

trait TaggableTrait
{
    #[ORM\ManyToMany(targetEntity: Tag::class, cascade: ['persist'])]
    #[ORM\OrderBy(['name' => 'ASC'])]
    #[Assert\Valid]
    private Collection $tags;

    public function getTags(): Collection
    {
        return $this->tags ??= new ArrayCollection();
    }

    public function addTag(Tag $tag): static
    {
        if (!$this->getTags()->contains($tag)) {
            $this->getTags()->add($tag);
        }

        return $this;
    }

    public function removeTag(Tag $tag): static
    {
        $this->getTags()->removeElement($tag);

        return $this;
    }
}
