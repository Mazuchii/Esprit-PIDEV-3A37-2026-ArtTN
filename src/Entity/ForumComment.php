<?php

namespace App\Entity;

use App\Repository\ForumCommentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ForumCommentRepository::class)]
class ForumComment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentContent = null;

    #[ORM\Column(nullable: true)]
    private ?int $commentVoteScore = null;

    #[ORM\Column(nullable: false)]
    private \DateTimeImmutable $commentCreatedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $commentUpdatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'forumComments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $commentAuthor = null;

    #[ORM\ManyToOne(inversedBy: 'postComments')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?ForumPost $commentPost = null;

    #[ORM\Column(length: 20, options: ['default' => 'pending'])]
    private string $moderationStatus = 'pending';

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $moderationScore = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $moderationReason = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $moderatedAt = null;

    #[ORM\ManyToOne]
    private ?User $moderatedBy = null;

    public function __construct()
    {
        $this->commentCreatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommentContent(): ?string
    {
        return $this->commentContent;
    }

    public function setCommentContent(string $commentContent): static
    {
        $this->commentContent = $commentContent;

        return $this;
    }

    public function getCommentVoteScore(): ?int
    {
        return $this->commentVoteScore;
    }

    public function setCommentVoteScore(int $commentVoteScore): static
    {
        $this->commentVoteScore = $commentVoteScore;

        return $this;
    }

    public function getCommentCreatedAt(): \DateTimeImmutable
    {
        return $this->commentCreatedAt;
    }

    public function setCommentCreatedAt(\DateTimeImmutable $commentCreatedAt): static
    {
        $this->commentCreatedAt = $commentCreatedAt;

        return $this;
    }

    public function getCommentUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->commentUpdatedAt;
    }

    public function setCommentUpdatedAt(?\DateTimeImmutable $commentUpdatedAt): static
    {
        $this->commentUpdatedAt = $commentUpdatedAt;

        return $this;
    }

    public function getCommentAuthor(): ?User
    {
        return $this->commentAuthor;
    }

    public function setCommentAuthor(?User $commentAuthor): static
    {
        $this->commentAuthor = $commentAuthor;

        return $this;
    }

    public function getCommentPost(): ?ForumPost
    {
        return $this->commentPost;
    }

    public function setCommentPost(?ForumPost $commentPost): static
    {
        $this->commentPost = $commentPost;

        return $this;
    }

    public function getModerationStatus(): ?string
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
}
