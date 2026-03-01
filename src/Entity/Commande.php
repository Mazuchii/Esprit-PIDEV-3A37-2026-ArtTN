<?php

namespace App\Entity;

use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\Index(name: 'idx_commande_date', columns: ['date'])]
#[ORM\Index(name: 'idx_commande_status', columns: ['status'])]
#[ORM\Index(name: 'idx_commande_user', columns: ['user_id'])]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $num = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(length: 20, options: ['default' => 'pending'])]
    private ?string $status = 'pending';

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'commandes', fetch: 'LAZY')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\OneToMany(mappedBy: 'commande', targetEntity: CommandeConfirme::class, fetch: 'LAZY')]
    private Collection $commandeConfirmes;

    public function __construct()
    {
        $this->commandeConfirmes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNum(): ?string
    {
        return $this->num;
    }

    public function setNum(?string $num): static
    {
        $this->num = $num;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        $this->date = $date;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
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

    /**
     * @return Collection<int, CommandeConfirme>
     */
    public function getCommandeConfirmes(): Collection
    {
        return $this->commandeConfirmes;
    }

    public function addCommandeConfirme(CommandeConfirme $commandeConfirme): static
    {
        if (!$this->commandeConfirmes->contains($commandeConfirme)) {
            $this->commandeConfirmes->add($commandeConfirme);
            $commandeConfirme->setCommande($this);
        }
        return $this;
    }

    public function removeCommandeConfirme(CommandeConfirme $commandeConfirme): static
    {
        if ($this->commandeConfirmes->removeElement($commandeConfirme)) {
            // set the owning side to null (unless already changed)
            if ($commandeConfirme->getCommande() === $this) {
                $commandeConfirme->setCommande(null);
            }
        }
        return $this;
    }
}
