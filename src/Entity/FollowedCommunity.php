<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class FollowedCommunity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: ForumCommunity::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?ForumCommunity $community = null;

    #[ORM\Column]
    private \DateTimeImmutable $followedAt;

    public function __construct()
    {
        $this->followedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getCommunity(): ?ForumCommunity
    {
        return $this->community;
    }

    public function setCommunity(?ForumCommunity $community): static
    {
        $this->community = $community;

        return $this;
    }

    public function getFollowedAt(): \DateTimeImmutable
    {
        return $this->followedAt;
    }

    public function setFollowedAt(\DateTimeImmutable $followedAt): static
    {
        $this->followedAt = $followedAt;

        return $this;
    }
}
