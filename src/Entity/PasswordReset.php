<?php

namespace App\Entity;

use App\Repository\PasswordResetRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PasswordResetRepository::class)]
class PasswordReset
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'passwordResets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null; // User peut être null si la relation le permet

    #[ORM\Column(length: 6)]
    private string $code; // Plus de ? (non-nullable)

    #[ORM\Column]
    private \DateTimeImmutable $expiresAt; // Plus de ? (non-nullable)

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isUsed = false; // Plus de ? (non-nullable)

    #[ORM\Column]
    private \DateTimeImmutable $createdAt; // Plus de ? (non-nullable)

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->expiresAt = new \DateTimeImmutable('+15 minutes');
        $this->isUsed = false;
        $this->code = $this->generateCode();
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function isValid(): bool
    {
        return !$this->isUsed && $this->expiresAt > new \DateTimeImmutable();
    }

    // Getters et Setters corrigés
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

    public function getCode(): string // Plus de ? dans le return type
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;
        return $this;
    }

    public function getExpiresAt(): \DateTimeImmutable // Plus de ?
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function isUsed(): bool // Plus de ?
    {
        return $this->isUsed;
    }

    public function setIsUsed(bool $isUsed): static
    {
        $this->isUsed = $isUsed;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable // Plus de ?
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }
}