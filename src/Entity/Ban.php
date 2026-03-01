<?php

namespace App\Entity;

use App\Repository\BanRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BanRepository::class)]
class Ban
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'bans')]  
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null; // User peut être null si le ban n'est pas associé

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $bannedUntil; // Plus de ?

    #[ORM\Column(type: 'text')]
    private string $reason; // Plus de ?

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt; // Plus de ?

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    // Getters et setters
    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): self { $this->user = $user; return $this; }
    
    public function getBannedUntil(): \DateTimeInterface { return $this->bannedUntil; }
    public function setBannedUntil(\DateTimeInterface $bannedUntil): self 
    { 
        $this->bannedUntil = $bannedUntil; 
        return $this; 
    }
    
    public function getReason(): string { return $this->reason; }
    public function setReason(string $reason): self 
    { 
        $this->reason = $reason; 
        return $this; 
    }
    
    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self 
    { 
        $this->createdAt = $createdAt; 
        return $this; 
    }
}