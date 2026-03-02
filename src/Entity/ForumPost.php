<?php

namespace App\Entity;

use App\Repository\ForumPostRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ForumPostRepository::class)]
class ForumPost
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\NotBlank(message: "Le titre est requis")]
    private ?string $postTitle = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 10000, maxMessage: "Le contenu ne peut pas dépasser {{ limit }} caractères")]
    private ?string $postContent = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: "L'URL de l'image ne peut pas dépasser {{ limit }} caractères")]
    private ?string $postImageUrl = null;

    #[ORM\Column(nullable: true)]
    private ?int $postVoteScore = null;

    #[ORM\Column(nullable: true)]
    private ?int $postCommentCount = null;

    #[ORM\Column(nullable: true)]
    private ?int $postViewCount = null;

    #[ORM\Column(nullable: true)]
    private ?bool $postIsPinned = null;

    #[ORM\Column(nullable: false)]
    private \DateTimeImmutable $postCreatedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $postUpdatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'forumPosts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $postAuthor = null;

    #[ORM\ManyToOne(inversedBy: 'communityPosts')]
    private ?ForumCommunity $postCommunity = null;

    /**
     * @var Collection<int, ForumComment>
     */
    #[ORM\OneToMany(targetEntity: ForumComment::class, mappedBy: 'commentPost', cascade: ['remove', 'persist'], orphanRemoval: true)]
    private Collection $postComments;

    /**
     * @var Collection<int, ModerationLog>
     */
    #[ORM\OneToMany(targetEntity: ModerationLog::class, mappedBy: 'post')]
    private Collection $moderationLogs;

    /**
     * @var Collection<int, ForumVote>
     */
    #[ORM\OneToMany(targetEntity: ForumVote::class, mappedBy: 'post', cascade: ['remove', 'persist'])]
    private Collection $votes;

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
        $this->postCreatedAt = new \DateTimeImmutable();
        $this->postComments = new ArrayCollection();
        $this->moderationLogs = new ArrayCollection();
        $this->votes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPostTitle(): ?string
    {
        return $this->postTitle;
    }

    public function setPostTitle(string $postTitle): static
    {
        $this->postTitle = $postTitle;

        return $this;
    }

    public function getPostContent(): ?string
    {
        return $this->postContent;
    }

    public function setPostContent(string $postContent): static
    {
        $this->postContent = $postContent;

        return $this;
    }

    public function getPostImageUrl(): ?string
    {
        return $this->postImageUrl;
    }

    public function setPostImageUrl(?string $postImageUrl): static
    {
        $this->postImageUrl = $postImageUrl;

        return $this;
    }

    public function getPostVoteScore(): ?int
    {
        return $this->postVoteScore;
    }

    public function setPostVoteScore(int $postVoteScore): static
    {
        $this->postVoteScore = $postVoteScore;

        return $this;
    }

    public function getPostCommentCount(): ?int
    {
        return $this->postCommentCount;
    }

    public function setPostCommentCount(int $postCommentCount): static
    {
        $this->postCommentCount = $postCommentCount;

        return $this;
    }

    public function getPostViewCount(): ?int
    {
        return $this->postViewCount;
    }

    public function setPostViewCount(int $postViewCount): static
    {
        $this->postViewCount = $postViewCount;

        return $this;
    }

    public function isPostIsPinned(): ?bool
    {
        return $this->postIsPinned;
    }

    public function setPostIsPinned(bool $postIsPinned): static
    {
        $this->postIsPinned = $postIsPinned;

        return $this;
    }

    public function getPostCreatedAt(): \DateTimeImmutable
    {
        return $this->postCreatedAt;
    }

    public function setPostCreatedAt(\DateTimeImmutable $postCreatedAt): static
    {
        $this->postCreatedAt = $postCreatedAt;

        return $this;
    }

    public function getPostUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->postUpdatedAt;
    }

    public function setPostUpdatedAt(?\DateTimeImmutable $postUpdatedAt): static
    {
        $this->postUpdatedAt = $postUpdatedAt;

        return $this;
    }

    public function getPostCommunity(): ?ForumCommunity
    {
        return $this->postCommunity;
    }

    public function setPostCommunity(?ForumCommunity $postCommunity): static
    {
        $this->postCommunity = $postCommunity;

        return $this;
    }

    public function getPostAuthor(): ?User
    {
        return $this->postAuthor;
    }

    public function setPostAuthor(?User $postAuthor): static
    {
        $this->postAuthor = $postAuthor;

        return $this;
    }

    /**
     * @return Collection<int, ForumComment>
     */
    public function getPostComments(): Collection
    {
        return $this->postComments;
    }

    public function addPostComment(ForumComment $postComment): static
    {
        if (!$this->postComments->contains($postComment)) {
            $this->postComments->add($postComment);
            $postComment->setCommentPost($this);
        }

        return $this;
    }

    public function removePostComment(ForumComment $postComment): static
    {
        if ($this->postComments->removeElement($postComment)) {
            // With orphanRemoval=true, Doctrine will automatically delete the comment
            // No need to set the owning side to null
        }

        return $this;
    }

    /**
     * @return Collection<int, ModerationLog>
     */
    public function getModerationLogs(): Collection
    {
        return $this->moderationLogs;
    }

    public function addModerationLog(ModerationLog $moderationLog): static
    {
        if (!$this->moderationLogs->contains($moderationLog)) {
            $this->moderationLogs->add($moderationLog);
            $moderationLog->setPost($this);
        }

        return $this;
    }

    public function removeModerationLog(ModerationLog $moderationLog): static
    {
        if ($this->moderationLogs->removeElement($moderationLog)) {
            // set the owning side to null (unless already changed)
            if ($moderationLog->getPost() === $this) {
                $moderationLog->setPost(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ForumVote>
     */
    public function getVotes(): Collection
    {
        return $this->votes;
    }

    public function addVote(ForumVote $vote): static
    {
        if (!$this->votes->contains($vote)) {
            $this->votes->add($vote);
            $vote->setPost($this);
        }

        return $this;
    }

    public function removeVote(ForumVote $vote): static
    {
        if ($this->votes->removeElement($vote)) {
            // set the owning side to null (unless already changed)
            if ($vote->getPost() === $this) {
                $vote->setPost(null);
            }
        }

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
