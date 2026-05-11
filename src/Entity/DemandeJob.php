<?php

namespace App\Entity;

use App\Repository\DemandeJobRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DemandeJobRepository::class)]
#[ORM\Table(name: 'demande_job')]
class DemandeJob
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(['min' => 1, 'max' => 255])]
    private ?string $candidat_id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\NotBlank]
    private ?string $cv_url = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\NotBlank]
    #[Assert\Length(['min' => 10, 'max' => 2000])]
    private ?string $lettre_motivation = null;

    #[ORM\Column(length: 20, nullable: true, options: ['default' => 'pending'])]
    private ?string $status = 'pending';

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $rdvDate = null;

    #[ORM\Column(nullable: true)]
    private ?int $matchingScore = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $matchingUpdatedAt = null;

    #[ORM\ManyToOne(targetEntity: OfferJob::class, inversedBy: 'demandeJobs')]
    #[ORM\JoinColumn(name: 'offre_id', referencedColumnName: 'id', nullable: true)]
    #[Assert\NotNull]
    private ?OfferJob $offre = null;
    public function getRdvDate(): ?\DateTimeInterface
    {
        return $this->rdvDate;
    }

    public function setRdvDate(?\DateTimeInterface $rdvDate): static
    {
        $this->rdvDate = $rdvDate;
        return $this;
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCandidatId(): ?string
    {
        return $this->candidat_id;
    }

    public function setCandidatId(?string $candidat_id): static
    {
        $this->candidat_id = $candidat_id;
        return $this;
    }

    public function getCvUrl(): ?string
    {
        return $this->cv_url;
    }

    public function setCvUrl(?string $cv_url): static
    {
        $this->cv_url = $cv_url;
        return $this;
    }

    public function getLettreMotivation(): ?string
    {
        return $this->lettre_motivation;
    }

    public function setLettreMotivation(?string $lettre_motivation): static
    {
        $this->lettre_motivation = $lettre_motivation;
        return $this;
    }

    public function getOffre(): ?OfferJob
    {
        return $this->offre;
    }

    public function setOffre(?OfferJob $offre): static
    {
        $this->offre = $offre;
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

    public function getMatchingScore(): ?int
    {
        return $this->matchingScore;
    }

    public function setMatchingScore(?int $matchingScore): static
    {
        $this->matchingScore = $matchingScore;
        return $this;
    }

    public function getMatchingUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->matchingUpdatedAt;
    }

    public function setMatchingUpdatedAt(?\DateTimeImmutable $matchingUpdatedAt): static
    {
        $this->matchingUpdatedAt = $matchingUpdatedAt;
        return $this;
    }

}
