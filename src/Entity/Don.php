<?php

namespace App\Entity;

use App\Repository\DonRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DonRepository::class)]
class Don
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: "Le montant est requis.")]
    #[Assert\Positive(message: "Le montant doit être un nombre positif.")]
    private ?float $montant = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: "La date du don est requise.")]
    #[Assert\LessThanOrEqual('today', message: "La date du don ne peut pas être dans le futur.")]
    private ?\DateTimeImmutable $dateDon = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $objet_sponsoring = null;

    #[ORM\Column(length: 20, options: ['default' => 'pending'])]
    private ?string $status = 'pending';

    #[ORM\ManyToOne(inversedBy: 'dons')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "Le sponsor est requis.")]
    private ?Sponsor $sponsor = null;

    #[ORM\ManyToOne(inversedBy: 'dons')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Pack $pack = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    #[Assert\NotNull(message: "L'événement est requis.")]
    private ?Evenement $evenement = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): static
    {
        $this->montant = $montant;

        return $this;
    }

    public function getDateDon(): ?\DateTimeImmutable
    {
        return $this->dateDon;
    }

    public function setDateDon(?\DateTimeImmutable $dateDon): static
    {
        $this->dateDon = $dateDon;

        return $this;
    }

    public function getObjetSponsoring(): ?string
    {
        return $this->objet_sponsoring;
    }

    public function setObjetSponsoring(?string $objet_sponsoring): static
    {
        $this->objet_sponsoring = $objet_sponsoring;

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

    public function getSponsor(): ?Sponsor
    {
        return $this->sponsor;
    }

    public function setSponsor(?Sponsor $sponsor): static
    {
        $this->sponsor = $sponsor;

        return $this;
    }

    public function getPack(): ?Pack
    {
        return $this->pack;
    }

    public function setPack(?Pack $pack): static
    {
        $this->pack = $pack;

        return $this;
    }

    public function getEvenement(): ?Evenement
    {
        return $this->evenement;
    }

    public function setEvenement(?Evenement $evenement): static
    {
        $this->evenement = $evenement;

        return $this;
    }
}
