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

    #[ORM\Column(type: Types::TEXT)]
    private ?string $commentContent = null;

    #[ORM\Column]
    private ?int $commentVoteScore = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $commentCreatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'forumComments')]
    private ?User $commentAuthor = null;

    #[ORM\ManyToOne(inversedBy: 'postComments')]
    private ?ForumPost $commentPost = null;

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

    public function getCommentCreatedAt(): ?\DateTimeImmutable
    {
        return $this->commentCreatedAt;
    }

    public function setCommentCreatedAt(\DateTimeImmutable $commentCreatedAt): static
    {
        $this->commentCreatedAt = $commentCreatedAt;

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
}
