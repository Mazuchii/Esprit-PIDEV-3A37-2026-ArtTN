<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: "L'email '{{ value }}' n'est pas valide.")]
    #[Assert\Length(max: 180, maxMessage: "L'email ne peut pas dépasser {{ limit }} caractères.")]
    private string $email; // Plus de ? (non-nullable)

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private string $password; // Plus de ? (non-nullable)

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(min: 2, max: 100, minMessage: "Le nom doit contenir au moins {{ limit }} caractères.", maxMessage: "Le nom ne peut pas dépasser {{ limit }} caractères.")]
    #[Assert\Regex(pattern: "/^[a-zA-ZÀ-ÿ\s'-]+$/", message: "Le nom ne peut contenir que des lettres, espaces, apostrophes et tirets.")]
    private ?string $nom = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(min: 2, max: 100, minMessage: "Le prénom doit contenir au moins {{ limit }} caractères.", maxMessage: "Le prénom ne peut pas dépasser {{ limit }} caractères.")]
    #[Assert\Regex(pattern: "/^[a-zA-ZÀ-ÿ\s'-]+$/", message: "Le prénom ne peut contenir que des lettres, espaces, apostrophes et tirets.")]
    private ?string $prenom = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Assert\LessThan("today", message: "La date de naissance doit être dans le passé.")]
    #[Assert\GreaterThan("-120 years", message: "La date de naissance semble invalide.")]
    private ?\DateTimeInterface $dateNaissance = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Regex(pattern: "/^[0-9+\-\s()]+$/", message: "Le numéro de téléphone n'est pas valide.")]
    #[Assert\Length(min: 8, max: 20, minMessage: "Le numéro de téléphone doit contenir au moins {{ limit }} caractères.", maxMessage: "Le numéro de téléphone ne peut pas dépasser {{ limit }} caractères.")]
    private ?string $telephone = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: "L'adresse ne peut pas dépasser {{ limit }} caractères.")]
    private ?string $adresse = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $role = null;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    /**
     * @var Collection<int, Reservation>
     */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'user')]
    private Collection $reservations;

    /**
     * @var Collection<int, Commande>
     */
    #[ORM\OneToMany(targetEntity: Commande::class, mappedBy: 'user')]
    private Collection $commandes;

    /**
     * @var Collection<int, ForumPost>
     */
    #[ORM\OneToMany(targetEntity: ForumPost::class, mappedBy: 'postAuthor')]
    private Collection $forumPosts;

    /**
     * @var Collection<int, ForumComment>
     */
    #[ORM\OneToMany(targetEntity: ForumComment::class, mappedBy: 'commentAuthor')]
    private Collection $forumComments;

    // Ajoutez cette propriété pour le mot de passe en clair (non persistée)
    private ?string $plainPassword = null;

    /**
     * @var Collection<int, PasswordReset>
     */
    #[ORM\OneToMany(targetEntity: PasswordReset::class, mappedBy: 'user')]
    private Collection $passwordResets;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $fraudScore = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $fraudLevel = null; // low, medium, high

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $isFraud = false;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $fraudCheckedAt = null;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $isActive = true; // Plus de ? (non-nullable) avec valeur par défaut

    /**
     * @var Collection<int, Ban>
     */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Ban::class, cascade: ['persist', 'remove'])]
    private Collection $bans;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
        $this->commandes = new ArrayCollection();
        $this->forumPosts = new ArrayCollection();
        $this->forumComments = new ArrayCollection();
        $this->passwordResets = new ArrayCollection();
        $this->bans = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string // Plus de ?
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @deprecated since Symfony 5.3, use getUserIdentifier instead
     */
    public function getUsername(): string
    {
        return $this->getUserIdentifier();
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        // Add ROLE_ADMIN if role is 'admin'
        if ($this->role === 'admin') {
            $roles[] = 'ROLE_ADMIN';
        }

        return array_unique($roles);
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): string // Plus de ?
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getDateNaissance(): ?\DateTimeInterface
    {
        return $this->dateNaissance;
    }

    public function setDateNaissance(?\DateTimeInterface $dateNaissance): static
    {
        $this->dateNaissance = $dateNaissance;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = $adresse;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setUser($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getUser() === $this) {
                $reservation->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Commande>
     */
    public function getCommandes(): Collection
    {
        return $this->commandes;
    }

    public function addCommande(Commande $commande): static
    {
        if (!$this->commandes->contains($commande)) {
            $this->commandes->add($commande);
            $commande->setUser($this);
        }

        return $this;
    }

    public function removeCommande(Commande $commande): static
    {
        if ($this->commandes->removeElement($commande)) {
            // set the owning side to null (unless already changed)
            if ($commande->getUser() === $this) {
                $commande->setUser(null);
            }
        }

        return $this;
    }

    public function isAdmin(): bool
    {
        return in_array('ROLE_ADMIN', $this->getRoles()) || $this->role === 'admin';
    }

    /**
     * @see UserInterface
     */
    public function getSalt(): ?string
    {
        // not needed when using the "bcrypt" algorithm in security.yaml
        return null;
    }

    /**
     * @return Collection<int, PasswordReset>
     */
    public function getPasswordResets(): Collection
    {
        return $this->passwordResets;
    }

    public function addPasswordReset(PasswordReset $passwordReset): static
    {
        if (!$this->passwordResets->contains($passwordReset)) {
            $this->passwordResets->add($passwordReset);
            $passwordReset->setUser($this);
        }

        return $this;
    }

    public function removePasswordReset(PasswordReset $passwordReset): static
    {
        if ($this->passwordResets->removeElement($passwordReset)) {
            // set the owning side to null (unless already changed)
            if ($passwordReset->getUser() === $this) {
                $passwordReset->setUser(null);
            }
        }

        return $this;
    }

    public function getFraudScore(): ?int
    {
        return $this->fraudScore;
    }

    public function setFraudScore(?int $fraudScore): static
    {
        $this->fraudScore = $fraudScore;
        return $this;
    }

    public function getFraudLevel(): ?string
    {
        return $this->fraudLevel;
    }

    public function setFraudLevel(?string $fraudLevel): static
    {
        $this->fraudLevel = $fraudLevel;
        return $this;
    }

    public function isFraud(): ?bool
    {
        return $this->isFraud;
    }

    public function setIsFraud(?bool $isFraud): static
    {
        $this->isFraud = $isFraud;
        return $this;
    }

    public function getFraudCheckedAt(): ?\DateTimeInterface
    {
        return $this->fraudCheckedAt;
    }

    public function setFraudCheckedAt(?\DateTimeInterface $fraudCheckedAt): static
    {
        $this->fraudCheckedAt = $fraudCheckedAt;
        return $this;
    }

    public function isActive(): bool // Plus de ?
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static // Type plus strict
    {
        $this->isActive = $isActive;
        return $this;
    }

    /**
     * @return Collection<int, Ban>
     */
    public function getBans(): Collection
    {
        return $this->bans;
    }

    public function addBan(Ban $ban): static
    {
        if (!$this->bans->contains($ban)) {
            $this->bans->add($ban);
            $ban->setUser($this);
        }

        return $this;
    }

    public function removeBan(Ban $ban): static
    {
        if ($this->bans->removeElement($ban)) {
            // set the owning side to null (unless already changed)
            if ($ban->getUser() === $this) {
                $ban->setUser(null);
            }
        }

        return $this;
    }

    /**
     * Vérifie si l'utilisateur est actuellement banni
     */
    public function isBanned(): bool
    {
        $now = new \DateTime();
        foreach ($this->bans as $ban) {
            if ($ban->getBannedUntil() > $now) {
                return true;
            }
        }
        return false;
    }

    /**
     * Récupère le ban actif (s'il existe)
     */
    public function getActiveBan(): ?Ban
    {
        $now = new \DateTime();
        foreach ($this->bans as $ban) {
            if ($ban->getBannedUntil() > $now) {
                return $ban;
            }
        }
        return null;
    }

    /**
     * Récupère le temps restant du ban actif
     */
    public function getBanRemainingTime(): ?string
    {
        $activeBan = $this->getActiveBan();
        if (!$activeBan) {
            return null;
        }

        $now = new \DateTime();
        $interval = $now->diff($activeBan->getBannedUntil());
        return $interval->format('%d jours %h heures %i minutes');
    }
}