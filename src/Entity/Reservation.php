<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'reservations')]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(name: 'event_id', referencedColumnName: 'id', nullable: false)]
    #[Assert\NotNull(message: 'Un événement doit être sélectionné.')]
    private ?Evenement $evenement = null;

    #[ORM\Column(name: 'client_name', length: 100)]
    #[Assert\NotBlank(message: 'Le nom du client est obligatoire.')]
    private ?string $clientName = null;

    #[ORM\Column(name: 'client_email', length: 100)]
    #[Assert\NotBlank(message: "L'email du client est obligatoire.")]
    #[Assert\Email(message: "L'email n'est pas valide.")]
    private ?string $clientEmail = null;

    #[ORM\Column(name: 'client_phone', length: 20, nullable: true)]
    private ?string $clientPhone = null;

    #[ORM\Column(name: 'reservation_date', type: Types::DATETIME_MUTABLE, nullable: true, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $reservationDate = null;

    #[ORM\Column(name: 'number_of_tickets', type: 'integer')]
    #[Assert\NotBlank(message: 'Le nombre de billets est obligatoire.')]
    #[Assert\Positive(message: 'Le nombre de billets doit être supérieur à 0.')]
    private ?int $numberOfTickets = null;

    #[ORM\Column(name: 'total_price', type: 'decimal', precision: 10, scale: 2)]
    private ?string $totalPrice = null;

    #[ORM\Column(name: 'status', length: 50, nullable: true, options: ['default' => 'PENDING'])]
    private ?string $status = 'PENDING';

    #[ORM\Column(name: 'payment_method', length: 50, nullable: true)]
    private ?string $paymentMethod = null;

    #[ORM\Column(name: 'special_requests', type: Types::TEXT, nullable: true)]
    private ?string $specialRequests = null;

    #[ORM\Column(name: 'qr_code', length: 255, nullable: true)]
    private ?string $qrCode = null;

    #[ORM\Column(name: 'selected_seats', type: Types::TEXT, nullable: true)]
    private ?string $selectedSeats = null;

    #[ORM\Column(name: 'event_date', type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $eventDate = null;

    #[ORM\Transient]
    private ?User $user = null;

    #[ORM\Transient]
    private ?string $surname = null;

    public function __construct()
    {
        $this->reservationDate = new \DateTime();
        $this->status = 'PENDING';
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getClientName(): ?string
    {
        return $this->clientName;
    }

    public function setClientName(string $clientName): static
    {
        $this->clientName = $clientName;
        return $this;
    }

    public function getClientEmail(): ?string
    {
        return $this->clientEmail;
    }

    public function setClientEmail(string $clientEmail): static
    {
        $this->clientEmail = $clientEmail;
        return $this;
    }

    public function getClientPhone(): ?string
    {
        return $this->clientPhone;
    }

    public function setClientPhone(?string $clientPhone): static
    {
        $this->clientPhone = $clientPhone;
        return $this;
    }

    public function getReservationDate(): ?\DateTimeInterface
    {
        return $this->reservationDate;
    }

    public function setReservationDate(\DateTimeInterface $reservationDate): static
    {
        $this->reservationDate = $reservationDate;
        return $this;
    }

    // Alias pour compatibilité
    public function getDateReservation(): ?\DateTimeInterface
    {
        return $this->reservationDate;
    }

    public function setDateReservation(\DateTimeInterface $dateReservation): static
    {
        $this->reservationDate = $dateReservation;
        return $this;
    }

    public function getNumberOfTickets(): ?int
    {
        return $this->numberOfTickets;
    }

    public function setNumberOfTickets(int $numberOfTickets): static
    {
        $this->numberOfTickets = $numberOfTickets;
        return $this;
    }

    // Alias pour compatibilité
    public function getNbPlaces(): ?int
    {
        return $this->numberOfTickets;
    }

    public function setNbPlaces(int $nbPlaces): static
    {
        $this->numberOfTickets = $nbPlaces;
        return $this;
    }

    public function getTotalPrice(): ?string
    {
        return $this->totalPrice;
    }

    public function setTotalPrice(string $totalPrice): static
    {
        $this->totalPrice = $totalPrice;
        return $this;
    }

    // Alias pour compatibilité
    public function getPrixTotal(): ?string
    {
        return $this->totalPrice;
    }

    public function setPrixTotal(string $prixTotal): static
    {
        $this->totalPrice = $prixTotal;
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

    // Alias pour compatibilité
    public function getStatut(): ?string
    {
        return $this->status;
    }

    public function setStatut(string $statut): static
    {
        $this->status = $statut;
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

    public function getSpecialRequests(): ?string
    {
        return $this->specialRequests;
    }

    public function setSpecialRequests(?string $specialRequests): static
    {
        $this->specialRequests = $specialRequests;
        return $this;
    }

    // Alias pour compatibilité
    public function getInformations(): ?string
    {
        return $this->specialRequests;
    }

    public function setInformations(?string $informations): static
    {
        $this->specialRequests = $informations;
        return $this;
    }

    public function getQrCode(): ?string
    {
        return $this->qrCode;
    }

    public function setQrCode(?string $qrCode): static
    {
        $this->qrCode = $qrCode;
        return $this;
    }

    public function getSelectedSeats(): ?string
    {
        return $this->selectedSeats;
    }

    public function setSelectedSeats(?string $selectedSeats): static
    {
        $this->selectedSeats = $selectedSeats;
        return $this;
    }

    public function getEventDate(): ?\DateTimeInterface
    {
        return $this->eventDate;
    }

    public function setEventDate(?\DateTimeInterface $eventDate): static
    {
        $this->eventDate = $eventDate;
        return $this;
    }

    // Alias pour compatibilité - anciens champs
    public function getName(): ?string
    {
        return $this->clientName;
    }

    public function setName(?string $name): static
    {
        $this->clientName = $name;
        return $this;
    }

    public function getMail(): ?string
    {
        return $this->clientEmail;
    }

    public function setMail(?string $mail): static
    {
        $this->clientEmail = $mail;
        return $this;
    }

    public function getTel(): ?string
    {
        return $this->clientPhone;
    }

    public function setTel(?string $tel): static
    {
        $this->clientPhone = $tel;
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

    public function getSurname(): ?string
    {
        return $this->surname;
    }

    public function setSurname(?string $surname): static
    {
        $this->surname = $surname;
        return $this;
    }

    public function getSiegesSelectionnes(): array
    {
        if (!$this->selectedSeats) {
            return [];
        }

        return array_map(
            fn (string $seatId): array => ['reference' => trim($seatId)],
            array_filter(explode(',', $this->selectedSeats))
        );
    }

    public function getFullName(): string
    {
        return $this->clientName ?? '';
    }

    public function __toString(): string
    {
        return $this->clientName . ' - ' . $this->clientEmail;
    }
}
