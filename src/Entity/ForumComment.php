<?php

namespace App\Entity;

use App\Repository\ForumCommentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ForumCommentRepository::class)]
#[ORM\Table(name: 'commentaire')]
class ForumComment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'comment_id', type: 'integer')]
    private ?int $commentId = null;

    #[ORM\ManyToOne(targetEntity: ForumPost::class, inversedBy: 'comments')]
    #[ORM\JoinColumn(name: 'post_id', referencedColumnName: 'post_id', nullable: false)]
    private ?ForumPost $post = null;

    #[ORM\Column(name: 'contenu', type: Types::TEXT)]
    #[Assert\NotBlank(message: "Le contenu du commentaire est requis")]
    #[Assert\Length(max: 5000, maxMessage: "Le commentaire ne peut pas dépasser {{ limit }} caractères")]
    private ?string $contenu = null;

    #[ORM\Column(name: 'author_id', length: 100)]
    private ?string $authorId = null;

    #[ORM\Column(name: 'date_creation', type: Types::DATETIME_MUTABLE, nullable: true, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $dateCreation = null;

    #[ORM\Transient]
    private ?User $commentAuthor = null;

    #[ORM\Transient]
    private string $moderationStatus = 'approved';

    #[ORM\Transient]
    private ?float $moderationScore = null;

    #[ORM\Transient]
    private ?string $moderationReason = null;

    #[ORM\Transient]
    private ?\DateTimeInterface $moderatedAt = null;

    #[ORM\Transient]
    private ?User $moderatedBy = null;

    #[ORM\Transient]
    private ?\DateTimeInterface $commentCreatedAt = null;

    public function __construct()
    {
        $this->dateCreation = new \DateTime();
    }

    public function getCommentId(): ?int
    {
        return $this->commentId;
    }

    // Alias pour compatibilité
    public function getId(): ?int
    {
        return $this->commentId;
    }

    public function getPost(): ?ForumPost
    {
        return $this->post;
    }

    public function setPost(?ForumPost $post): static
    {
        $this->post = $post;
        return $this;
    }

    // Alias pour compatibilité
    public function getCommentPost(): ?ForumPost
    {
        return $this->post;
    }

    public function setCommentPost(?ForumPost $commentPost): static
    {
        $this->post = $commentPost;
        return $this;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): static
    {
        $this->contenu = $contenu;
        return $this;
    }

    // Alias pour compatibilité
    public function getCommentContent(): ?string
    {
        return $this->contenu;
    }

    public function setCommentContent(string $commentContent): static
    {
        $this->contenu = $commentContent;
        return $this;
    }

    public function getAuthorId(): ?string
    {
        return $this->authorId;
    }

    public function setAuthorId(string $authorId): static
    {
        $this->authorId = $authorId;
        return $this;
    }

    public function getCommentAuthor(): ?User
    {
        return $this->commentAuthor;
    }

    public function setCommentAuthor(?User $commentAuthor): static
    {
        $this->commentAuthor = $commentAuthor;
        $this->authorId = $commentAuthor ? (string) $commentAuthor->getId() : null;
        return $this;
    }

    public function getCommentCreatedAt(): \DateTimeInterface
    {
        return $this->dateCreation ?? $this->commentCreatedAt ?? new \DateTimeImmutable();
    }

    public function setCommentCreatedAt(?\DateTimeInterface $commentCreatedAt): static
    {
        $this->dateCreation = $commentCreatedAt;
        return $this;
    }

    public function getDateCreation(): ?\DateTimeInterface
    {
        return $this->dateCreation;
    }

    public function setDateCreation(?\DateTimeInterface $dateCreation): static
    {
        $this->dateCreation = $dateCreation;
        return $this;
    }

    public function setCommentUpdatedAt(?\DateTimeInterface $updatedAt): static
    {
        return $this;
    }

    public function getCommentVoteScore(): int
    {
        return 0;
    }

    public function setCommentVoteScore(int $score): static
    {
        return $this;
    }

    public function getModerationStatus(): string
    {
        return $this->moderationStatus;
    }

    public function setModerationStatus(string $moderationStatus): static
    {
        $this->moderationStatus = $moderationStatus;
        return $this;
    }

    public function getModerationScore(): ?float
    {
        return $this->moderationScore;
    }

    public function setModerationScore(?float $moderationScore): static
    {
        $this->moderationScore = $moderationScore;
        return $this;
    }

    public function getModerationReason(): ?string
    {
        return $this->moderationReason;
    }

    public function setModerationReason(?string $moderationReason): static
    {
        $this->moderationReason = $moderationReason;
        return $this;
    }

    public function getModeratedAt(): ?\DateTimeInterface
    {
        return $this->moderatedAt;
    }

    public function setModeratedAt(?\DateTimeInterface $moderatedAt): static
    {
        $this->moderatedAt = $moderatedAt;
        return $this;
    }

    public function getModeratedBy(): ?User
    {
        return $this->moderatedBy;
    }

    public function setModeratedBy(?User $moderatedBy): static
    {
        $this->moderatedBy = $moderatedBy;
        return $this;
    }

    public function __toString(): string
    {
        return substr($this->contenu ?? '', 0, 50) . '...';
    }
}
