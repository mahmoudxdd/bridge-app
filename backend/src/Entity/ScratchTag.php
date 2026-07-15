<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'scratch_tags')]
class ScratchTag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100)]
    private ?string $tagname = null;

    #[ORM\ManyToMany(targetEntity: ScratchArticle::class, mappedBy: 'tags')]
    private Collection $articles;

    public function __construct()
    {
        $this->articles = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTagname(): ?string
    {
        return $this->tagname;
    }

    public function setTagname(?string $tagname): static
    {
        $this->tagname = $tagname;
        return $this;
    }

    /**
     * @return Collection<int, ScratchArticle>
     */
    public function getArticles(): Collection
    {
        return $this->articles;
    }

    public function addArticle(ScratchArticle $article): static
    {
        if (!$this->articles->contains($article)) {
            $this->articles->add($article);
            $article->addTag($this);
        }
        return $this;
    }

    public function removeArticle(ScratchArticle $article): static
    {
        if ($this->articles->removeElement($article)) {
            $article->removeTag($this);
        }
        return $this;
    }
}
