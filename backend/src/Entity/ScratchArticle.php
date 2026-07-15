<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'scratch_articles')]
class ScratchArticle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $articleTitre = null;

    #[ORM\ManyToOne(targetEntity: Bureau::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Bureau $bureau = null;

    #[ORM\ManyToMany(targetEntity: ScratchTag::class, inversedBy: 'articles')]
    #[ORM\JoinTable(name: 'scratch_article_tag')]
    private Collection $tags;

    public function __construct()
    {
        $this->tags = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticleTitre(): ?string
    {
        return $this->articleTitre;
    }

    public function setArticleTitre(?string $articleTitre): static
    {
        $this->articleTitre = $articleTitre;
        return $this;
    }

    public function getBureau(): ?Bureau
    {
        return $this->bureau;
    }

    public function setBureau(?Bureau $bureau): static
    {
        $this->bureau = $bureau;
        return $this;
    }

    /**
     * @return Collection<int, ScratchTag>
     */
    public function getTags(): Collection
    {
        return $this->tags;
    }

    public function addTag(ScratchTag $tag): static
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }
        return $this;
    }

    public function removeTag(ScratchTag $tag): static
    {
        $this->tags->removeElement($tag);
        return $this;
    }
}
