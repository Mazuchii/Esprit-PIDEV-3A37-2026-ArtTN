<?php

namespace App\Entity;

use App\Repository\ForumCommunityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ForumCommunityRepository::class)]
#[ORM\Table(name: 'categories')]
#[ORM\UniqueConstraint(name: 'uniq_forum_category_name', columns: ['name'])]
class ForumCommunity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'name', length: 100)]
    #[Assert\NotBlank(message: "Le nom de la catégorie est requis")]
    private ?string $name = null;

    #[ORM\Column(name: 'description', type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'icon', length: 50, nullable: true)]
    private ?string $icon = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_MUTABLE, nullable: true, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $createdAt = null;

    /**
     * @var Collection<int, ForumPost>
     */
    #[ORM\OneToMany(targetEntity: ForumPost::class, mappedBy: 'postCommunity')]
    private Collection $posts;

    public function __construct()
    {
        $this->posts = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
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

    // Alias pour compatibilité
    public function getCommunityName(): ?string
    {
        return $this->name;
    }

    public function setCommunityName(string $communityName): static
    {
        $this->name = $communityName;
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

    // Alias pour compatibilité
    public function getCommunityDescription(): ?string
    {
        return $this->description;
    }

    public function setCommunityDescription(?string $communityDescription): static
    {
        $this->description = $communityDescription;
        return $this;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(?string $icon): static
    {
        $this->icon = $icon;
        return $this;
    }

    // Alias pour compatibilité
    public function getCommunityIcon(): ?string
    {
        return $this->icon;
    }

    public function setCommunityIcon(?string $communityIcon): static
    {
        $this->icon = $communityIcon;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /**
     * @return Collection<int, ForumPost>
     */
    public function getPosts(): Collection
    {
        return $this->posts;
    }

    public function getCommunityMemberCount(): int
    {
        return max(1, $this->posts->count());
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }
}
