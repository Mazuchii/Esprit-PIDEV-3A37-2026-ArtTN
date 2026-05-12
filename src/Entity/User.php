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
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: "L'email '{{ value }}' n'est pas valide.")]
    #[Assert\Length(max: 100, maxMessage: "L'email ne peut pas dépasser {{ limit }} caractères.")]
    private ?string $email = null;

    /**
     * @var string The hashed password
     */
    #[ORM\Column(length: 255)]
    private ?string $password = null;

    // full_name -> mapped to $nom (getter getNom() / setNom())
    #[ORM\Column(name: 'full_name', length: 100, nullable: false)]
    #[Assert\Length(min: 2, max: 100, minMessage: "Le nom doit contenir au moins {{ limit }} caractères.", maxMessage: "Le nom ne peut pas dépasser {{ limit }} caractères.")]
    private ?string $nom = null;

    // username -> mapped to $prenom (getter getPrenom() / setPrenom())
    #[ORM\Column(name: 'username', length: 50, nullable: false)]
    #[Assert\Length(min: 2, max: 50, minMessage: "Le prénom doit contenir au moins {{ limit }} caractères.", maxMessage: "Le prénom ne peut pas dépasser {{ limit }} caractères.")]
    private ?string $prenom = null;

    // Non présent dans esprit_museum.users -> transient
    #[ORM\Transient]
    private ?\DateTimeInterface $dateNaissance = null;

    #[ORM\Column(name: 'profile_picture', length: 500, nullable: true)]
    private ?string $profilePicture = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_MUTABLE, nullable: true, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(name: 'last_login', type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $lastLogin = null;

    // telephone et adresse ne sont PAS dans esprit_museum.users -> transient
    #[ORM\Transient]
    private ?string $telephone = null;

    #[ORM\Transient]
    private ?string $adresse = null;

    // role -> enum('ADMIN','USER') dans esprit_museum.users
    #[ORM\Column(name: 'role', length: 20, nullable: true, options: ['default' => 'USER'])]
    private ?string $role = 'USER';

    // roles (json) n'existe pas dans esprit_museum.users -> transient
    #[ORM\Transient]
    private array $roles = [];

    // is_active -> tinyint(1) dans esprit_museum.users
    #[ORM\Column(name: 'is_active', type: 'boolean', nullable: true, options: ['default' => true])]
    private ?bool $isActive = true;

    // fraud_* colonnes n'existent pas dans esprit_museum.users -> transient
    #[ORM\Transient]
    private ?int $fraudScore = null;

    #[ORM\Transient]
    private ?string $fraudLevel = null;

    #[ORM\Transient]
    private ?bool $isFraud = false;

    #[ORM\Transient]
    private ?\DateTimeInterface $fraudCheckedAt = null;

    /**
     * @var Collection<int, Commande>
     */
    #[ORM\OneToMany(targetEntity: Commande::class, mappedBy: 'user')]
    private Collection $commandes;

    // Mot de passe en clair (non persisté)
    private ?string $plainPassword = null;

    public function __construct()
    {
        $this->commandes = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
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
        return (string) $this->email;
    }

    /**
     * @deprecated since Symfony 5.3, use getUserIdentifier instead
     */
    public function getUsername(): string
    {
        return $this->getUserIdentifier();
    }

    public function getLoginUsername(): string
    {
        return (string) $this->prenom;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];

        // Add ROLE_ADMIN if role is 'ADMIN' or 'admin'
        if ($this->role !== null && strtoupper($this->role) === 'ADMIN') {
            $roles[] = 'ROLE_ADMIN';
        }

        return array_unique($roles);
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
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

    public function setPlainPassword(string $plainPassword): static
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

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getFullName(): ?string
    {
        return $this->nom;
    }

    public function setFullName(string $fullName): static
    {
        $this->nom = $fullName;
        return $this;
    }

    public function getJavaUsername(): ?string
    {
        return $this->prenom;
    }

    public function setJavaUsername(string $username): static
    {
        $this->prenom = $username;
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
        $this->role = in_array('ROLE_ADMIN', $roles, true) || in_array('ADMIN', $roles, true) ? 'ADMIN' : 'USER';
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
        return strtoupper((string)$this->role) === 'ADMIN';
    }

    public function isBanned(): bool
    {
        return $this->isActive === false;
    }

    public function getActiveBan()
    {
        return null;
    }

    public function getBanRemainingTime(): ?string
    {
        return null;
    }

    /**
     * @see UserInterface
     */
    public function getSalt(): ?string
    {
        // not needed when using the "bcrypt" algorithm in security.yaml
        return null;
    }

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(?bool $isActive): static
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getProfilePicture(): ?string
    {
        return $this->profilePicture;
    }

    public function setProfilePicture(?string $profilePicture): static
    {
        $this->profilePicture = $profilePicture;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getLastLogin(): ?\DateTimeInterface
    {
        return $this->lastLogin;
    }

    public function setLastLogin(?\DateTimeInterface $lastLogin): static
    {
        $this->lastLogin = $lastLogin;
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
}
