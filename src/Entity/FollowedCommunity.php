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

    #[ORM\Column(length: 255)]
    private ?string $userIdentifier = null;

    #[ORM\ManyToOne(targetEntity: ForumCommunity::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?ForumCommunity $community = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $followedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserIdentifier(): ?string
    {
        return $this->userIdentifier;
    }

    public function setUserIdentifier(string $userIdentifier): static
    {
        $this->userIdentifier = $userIdentifier;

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

    public function getFollowedAt(): ?\DateTimeImmutable
    {
        return $this->followedAt;
    }

    public function setFollowedAt(\DateTimeImmutable $followedAt): static
    {
        $this->followedAt = $followedAt;

        return $this;
    }
}
