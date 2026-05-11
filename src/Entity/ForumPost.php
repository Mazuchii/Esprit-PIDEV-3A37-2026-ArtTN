<?php

namespace App\Entity;

use App\Repository\ForumPostRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ForumPostRepository::class)]
#[ORM\Table(name: 'post')]
class ForumPost
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'post_id', type: 'integer')]
    private ?int $postId = null;

    #[ORM\Column(name: 'post_titre', length: 100)]
    #[Assert\NotBlank(message: "Le titre est requis")]
    #[Assert\Length(min: 3, max: 100)]
    private ?string $postTitre = null;

    #[ORM\Column(name: 'post_contenu', type: Types::TEXT)]
    #[Assert\Length(max: 10000, maxMessage: "Le contenu ne peut pas dépasser {{ limit }} caractères")]
    private ?string $postContenu = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'author_id', referencedColumnName: 'id', nullable: false)]
    private ?User $postAuthor = null;

    #[ORM\Column(name: 'date_creation', type: Types::DATETIME_MUTABLE, nullable: true, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $dateCreation = null;

    #[ORM\ManyToOne(targetEntity: ForumCommunity::class, inversedBy: 'posts')]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: true)]
    private ?ForumCommunity $postCommunity = null;

    #[ORM\Column(name: 'views', type: 'integer', nullable: true, options: ['default' => 0])]
    private ?int $views = 0;

    #[ORM\Column(name: 'likes', type: 'integer', nullable: true, options: ['default' => 0])]
    private ?int $likes = 0;

    #[ORM\Column(name: 'dislikes', type: 'integer', nullable: true, options: ['default' => 0])]
    private ?int $dislikes = 0;

    #[ORM\Column(name: 'image_url', length: 255, nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column(name: 'report_count', type: 'integer', nullable: true, options: ['default' => 0])]
    private ?int $reportCount = 0;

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

    /**
     * @var Collection<int, ForumComment>
     */
    #[ORM\OneToMany(targetEntity: ForumComment::class, mappedBy: 'post', cascade: ['remove'], orphanRemoval: true)]
    private Collection $comments;

    public function __construct()
    {
        $this->comments = new ArrayCollection();
        $this->dateCreation = new \DateTime();
        $this->views = 0;
        $this->likes = 0;
        $this->dislikes = 0;
        $this->reportCount = 0;
    }

    // Getters et Setters

    public function getPostId(): ?int
    {
        return $this->postId;
    }

    // Alias pour compatibilité
    public function getId(): ?int
    {
        return $this->postId;
    }

    public function getPostTitre(): ?string
    {
        return $this->postTitre;
    }

    public function setPostTitre(string $postTitre): static
    {
        $this->postTitre = $postTitre;
        return $this;
    }

    // Alias pour compatibilité
    public function getPostTitle(): ?string
    {
        return $this->postTitre;
    }

    public function setPostTitle(string $postTitle): static
    {
        $this->postTitre = $postTitle;
        return $this;
    }

    public function getPostContenu(): ?string
    {
        return $this->postContenu;
    }

    public function setPostContenu(string $postContenu): static
    {
        $this->postContenu = $postContenu;
        return $this;
    }

    // Alias pour compatibilité
    public function getPostContent(): ?string
    {
        return $this->postContenu;
    }

    public function setPostContent(string $postContent): static
    {
        $this->postContenu = $postContent;
        return $this;
    }

    public function getAuthorId(): ?int
    {
        return $this->postAuthor?->getId();
    }

    public function setAuthorId(int $authorId): static
    {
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

    public function getDateCreation(): ?\DateTimeInterface
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeInterface $dateCreation): static
    {
        $this->dateCreation = $dateCreation;
        return $this;
    }

    // Alias pour compatibilité
    public function getPostCreatedAt(): ?\DateTimeInterface
    {
        return $this->dateCreation;
    }

    public function setPostCreatedAt(\DateTimeInterface $postCreatedAt): static
    {
        $this->dateCreation = $postCreatedAt;
        return $this;
    }

    public function getCategoryId(): ?int
    {
        return $this->postCommunity?->getId();
    }

    public function setCategoryId(?int $categoryId): static
    {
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

    public function getViews(): ?int
    {
        return $this->views;
    }

    public function setViews(int $views): static
    {
        $this->views = $views;
        return $this;
    }

    // Alias pour compatibilité
    public function getPostViewCount(): ?int
    {
        return $this->views;
    }

    public function setPostViewCount(int $postViewCount): static
    {
        $this->views = $postViewCount;
        return $this;
    }

    public function getLikes(): ?int
    {
        return $this->likes;
    }

    public function setLikes(int $likes): static
    {
        $this->likes = $likes;
        return $this;
    }

    // Alias pour compatibilité
    public function getPostLikes(): ?int
    {
        return $this->likes;
    }

    public function setPostLikes(int $postLikes): static
    {
        $this->likes = $postLikes;
        return $this;
    }

    public function getDislikes(): ?int
    {
        return $this->dislikes;
    }

    public function setDislikes(int $dislikes): static
    {
        $this->dislikes = $dislikes;
        return $this;
    }

    // Alias pour compatibilité
    public function getPostDislikes(): ?int
    {
        return $this->dislikes;
    }

    public function setPostDislikes(int $postDislikes): static
    {
        $this->dislikes = $postDislikes;
        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(?string $imageUrl): static
    {
        $this->imageUrl = $imageUrl;
        return $this;
    }

    // Alias pour compatibilité
    public function getPostImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setPostImageUrl(?string $postImageUrl): static
    {
        $this->imageUrl = $postImageUrl;
        return $this;
    }

    public function getReportCount(): ?int
    {
        return $this->reportCount;
    }

    public function setReportCount(int $reportCount): static
    {
        $this->reportCount = $reportCount;
        return $this;
    }

    /**
     * @return Collection<int, ForumComment>
     */
    public function getComments(): Collection
    {
        return $this->comments;
    }

    // Alias pour compatibilité
    public function getPostComments(): Collection
    {
        return $this->comments;
    }

    public function addComment(ForumComment $comment): static
    {
        if (!$this->comments->contains($comment)) {
            $this->comments->add($comment);
            $comment->setPost($this);
        }
        return $this;
    }

    public function removeComment(ForumComment $comment): static
    {
        if ($this->comments->removeElement($comment)) {
            if ($comment->getPost() === $this) {
                $comment->setPost(null);
            }
        }
        return $this;
    }

    // Alias pour compatibilité
    public function addPostComment(ForumComment $postComment): static
    {
        return $this->addComment($postComment);
    }

    public function removePostComment(ForumComment $postComment): static
    {
        return $this->removeComment($postComment);
    }

    // Méthode pour calculer le score (likes - dislikes)
    public function getPostVoteScore(): int
    {
        return $this->likes - $this->dislikes;
    }

    public function setPostVoteScore(int $score): static
    {
        $this->likes = max(0, $score);
        $this->dislikes = 0;
        return $this;
    }

    // Méthode pour compter les commentaires
    public function getPostCommentCount(): int
    {
        return $this->comments->count();
    }

    public function setPostCommentCount(int $count): static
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

    public function setPostUpdatedAt(?\DateTimeInterface $updatedAt): static
    {
        return $this;
    }

    public function __toString(): string
    {
        return $this->postTitre ?? '';
    }
}
