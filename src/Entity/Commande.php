<?php

namespace App\Entity;

use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\Table(name: 'orders')]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'commandes')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false)]
    private ?User $user = null;

    #[ORM\OneToMany(mappedBy: 'commande', targetEntity: CommandeConfirme::class)]
    private Collection $commandeConfirmes;

    #[ORM\Column(name: 'order_date', type: Types::DATETIME_MUTABLE, nullable: true, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(name: 'total_amount', type: 'decimal', precision: 10, scale: 2)]
    private ?string $totalAmount = null;

    #[ORM\Column(name: 'status', length: 50, nullable: true, options: ['default' => 'PENDING'])]
    private ?string $status = 'PENDING';

    #[ORM\Column(name: 'shipping_address', type: 'text', nullable: true)]
    private ?string $shippingAddress = null;

    #[ORM\Column(name: 'payment_method', length: 50, nullable: true)]
    private ?string $paymentMethod = null;

    #[ORM\Transient]
    private ?string $num = null;

    public function __construct()
    {
        $this->commandeConfirmes = new ArrayCollection();
        $this->date = new \DateTime();
        $this->totalAmount = '0.00';
        $this->status = 'PENDING';
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getTotalAmount(): ?string
    {
        return $this->totalAmount;
    }

    public function setTotalAmount(?string $totalAmount): static
    {
        $this->totalAmount = $totalAmount;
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

    public function getShippingAddress(): ?string
    {
        return $this->shippingAddress;
    }

    public function setShippingAddress(?string $shippingAddress): static
    {
        $this->shippingAddress = $shippingAddress;
        return $this;
    }

    public function getPaymentMethod(): ?string
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(?string $paymentMethod): static
    {
        $this->paymentMethod = $paymentMethod;
        return $this;
    }

    public function getNum(): ?string
    {
        return $this->num ?? ('order_' . ($this->id ?? 'new'));
    }

    public function setNum(?string $num): static
    {
        $this->num = $num;
        return $this;
    }

    public function recalculateTotal(): static
    {
        $total = 0.0;
        foreach ($this->commandeConfirmes as $item) {
            $total += (float) $item->getPrixTotal();
        }
        $this->totalAmount = number_format($total, 2, '.', '');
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
            if ($commandeConfirme->getCommande() === $this) {
                $commandeConfirme->setCommande(null);
            }
        }
        return $this;
    }
}
