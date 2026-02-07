<?php

namespace App\Entity;

use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\CommandeConfirme;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', unique: true)]
    private ?string $num = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $date = null;

    #[ORM\OneToMany(mappedBy: 'commande', targetEntity: CommandeConfirme::class)]
    private Collection $commandeConfirme;

    public function __construct()
    {
        $this->commandeConfirme = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNum(): ?string
    {
        return $this->num;
    }

    public function setNum(string $num): static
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

    /**
     * @return Collection<int, CommandeConfirme>
     */
    public function getCommandeConfirme(): Collection
    {
        return $this->commandeConfirme;
    }

    public function addCommandeConfirme(CommandeConfirme $commandeConfirme): static
    {
        if (!$this->commandeConfirme->contains($commandeConfirme)) {
            $this->commandeConfirme->add($commandeConfirme);
            $commandeConfirme->setCommande($this);
        }

        return $this;
    }

    public function removeCommandeConfirme(CommandeConfirme $commandeConfirme): static
    {
        if ($this->commandeConfirme->removeElement($commandeConfirme)) {
            // set the owning side to null (unless already changed)
            if ($commandeConfirme->getCommande() === $this) {
                $commandeConfirme->setCommande(null);
            }
        }

        return $this;
    }
}
