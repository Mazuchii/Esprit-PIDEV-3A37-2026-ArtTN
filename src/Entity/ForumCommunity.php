<?php

namespace App\Entity;

use App\Repository\ForumCommunityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ForumCommunityRepository::class)]
class ForumCommunity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $communityName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $communitySlug = null;

    #[ORM\Column(nullable: false)]
    private \DateTimeImmutable $communityCreatedAt;

    #[ORM\Column(nullable: true)]
    private ?int $communityMemberCount = null;

    /**
     * @var Collection<int, ForumPost>
     */
    #[ORM\OneToMany(targetEntity: ForumPost::class, mappedBy: 'postCommunity')]
    private Collection $communityPosts;

    public function __construct()
    {
        $this->communityCreatedAt = new \DateTimeImmutable();
        $this->communityPosts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommunityName(): ?string
    {
        return $this->communityName;
    }

    public function setCommunityName(?string $communityName): static
    {
        $this->communityName = $communityName;

        return $this;
    }

    public function getCommunitySlug(): ?string
    {
        return $this->communitySlug;
    }

    public function setCommunitySlug(string $communitySlug): static
    {
        $this->communitySlug = $communitySlug;

        return $this;
    }

    public function getCommunityCreatedAt(): \DateTimeImmutable
    {
        return $this->communityCreatedAt;
    }

    public function setCommunityCreatedAt(\DateTimeImmutable $communityCreatedAt): static
    {
        $this->communityCreatedAt = $communityCreatedAt;

        return $this;
    }

    public function getCommunityMemberCount(): ?int
    {
        return $this->communityMemberCount;
    }

    public function setCommunityMemberCount(int $communityMemberCount): static
    {
        $this->communityMemberCount = $communityMemberCount;

        return $this;
    }

    /**
     * @return Collection<int, ForumPost>
     */
    public function getCommunityPosts(): Collection
    {
        return $this->communityPosts;
    }

    public function addCommunityPost(ForumPost $communityPost): static
    {
        if (!$this->communityPosts->contains($communityPost)) {
            $this->communityPosts->add($communityPost);
            $communityPost->setPostCommunity($this);
        }

        return $this;
    }

    public function removeCommunityPost(ForumPost $communityPost): static
    {
        if ($this->communityPosts->removeElement($communityPost)) {
            // set the owning side to null (unless already changed)
            if ($communityPost->getPostCommunity() === $this) {
                $communityPost->setPostCommunity(null);
            }
        }

        return $this;
    }
}
