<?php

namespace App\Entity;

use App\Repository\OfferJobRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types; // Import nécessaire pour le type TEXT
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OfferJobRepository::class)]
#[ORM\Table(name: 'offer_job')]
class OfferJob
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // --- AJOUT DES CHAMPS MANQUANTS ---
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(['min' => 5, 'max' => 255])]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(['min' => 10, 'max' => 5000])]
    private ?string $description = null;

    #[ORM\Column(nullable: true)]
    #[Assert\NotBlank]
    #[Assert\Positive]
    private ?float $salaire = null;

    /**
     * @var Collection<int, DemandeJob>
     */
    #[ORM\OneToMany(targetEntity: DemandeJob::class, mappedBy: 'offre')]
    private Collection $demandeJobs;

    public function __construct()
    {
        $this->demandeJobs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    // --- GETTERS ET SETTERS POUR LE TITRE ---
    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;
        return $this;
    }

    // --- GETTERS ET SETTERS POUR LA DESCRIPTION ---
    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    // --- GETTERS ET SETTERS POUR LE SALAIRE ---
    public function getSalaire(): ?float
    {
        return $this->salaire;
    }

    public function setSalaire(?float $salaire): static
    {
        $this->salaire = $salaire;
        return $this;
    }

    /**
     * @return Collection<int, DemandeJob>
     */
    public function getDemandeJobs(): Collection
    {
        return $this->demandeJobs;
    }

    public function addDemandeJob(DemandeJob $demandeJob): static
    {
        if (!$this->demandeJobs->contains($demandeJob)) {
            $this->demandeJobs->add($demandeJob);
            $demandeJob->setOffre($this);
        }
        return $this;
    }

    public function removeDemandeJob(DemandeJob $demandeJob): static
    {
        if ($this->demandeJobs->removeElement($demandeJob)) {
            if ($demandeJob->getOffre() === $this) {
                $demandeJob->setOffre(null);
            }
        }
        return $this;
    }

    // --- M�?THODE MAGIQUE POUR LES FORMULAIRES ---
    public function __toString(): string
    {
        return $this->titre ?? 'Sans titre';
    }
}