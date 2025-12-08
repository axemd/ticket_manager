<?php
namespace App\Entity;

use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\TicketHistory;
use App\Entity\Tag;
use App\Entity\TicketStatus;
use App\Repository\TicketRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TicketRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Ticket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::INTEGER)]
    private ?int $priority = null;

    #[ORM\ManyToMany(targetEntity: Tag::class, inversedBy: 'tickets')]
    #[ORM\JoinTable(name: 'ticket_tag')]
    private Collection $tags;

    #[ORM\ManyToOne(targetEntity: TicketStatus::class, inversedBy: 'tickets')]
    #[ORM\JoinColumn(nullable: true)]
    private ?TicketStatus $status = null;

    #[ORM\ManyToOne(inversedBy: 'tickets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Category $category = null;

    #[ORM\OneToMany(mappedBy: 'ticket', targetEntity: Comment::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $comments;

    #[ORM\OneToMany(mappedBy: 'ticket', targetEntity: TicketHistory::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['changedAt' => 'DESC'])]
    private Collection $histories;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $createdBy = null;

    public function __construct()
    {
        $this->comments = new ArrayCollection();
        $this->histories = new ArrayCollection();
        $this->tags = new ArrayCollection();
        $timezone = new \DateTimeZone('Europe/Paris');
        $this->createdAt = new \DateTime('now', $timezone);
        $this->updatedAt = new \DateTime('now', $timezone);
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $timezone = new \DateTimeZone('Europe/Paris');
        $this->updatedAt = new \DateTime('now', $timezone);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getPriority(): ?int
    {
        return $this->priority;
    }

    public function setPriority(int $priority): self
    {
        $this->priority = $priority;
        return $this;
    }

    public function getTags(): Collection
    {
        return $this->tags;
    }

    public function addTag(Tag $tag): self
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }
        return $this;
    }

    public function removeTag(Tag $tag): self
    {
        $this->tags->removeElement($tag);
        return $this;
    }

    public function getStatus(): ?TicketStatus
    {
        return $this->status;
    }

    public function setStatus(?TicketStatus $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getComments(): Collection
    {
        return $this->comments;
    }

    public function addComment(Comment $comment): self
    {
        if (!$this->comments->contains($comment)) {
            $this->comments->add($comment);
            $comment->setTicket($this);
        }
        return $this;
    }

    public function removeComment(Comment $comment): self
    {
        if ($this->comments->removeElement($comment) && $comment->getTicket() === $this) {
            $comment->setTicket(null);
        }
        return $this;
    }

    public function getHistories(): Collection
    {
        return $this->histories;
    }

    public function addHistory(TicketHistory $history): self
    {
        if (!$this->histories->contains($history)) {
            $this->histories->add($history);
            $history->setTicket($this);
        }
        return $this;
    }

    public function removeHistory(TicketHistory $history): self
    {
        if ($this->histories->removeElement($history) && $history->getTicket() === $this) {
            $history->setTicket(null);
        }
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    public function getLastInteractionDate(): ?\DateTimeInterface
    {
        $dates = [$this->updatedAt];

        // Ajouter la date du dernier commentaire
        if ($this->comments->count() > 0) {
            $lastComment = $this->comments->first();
            if ($lastComment && $lastComment->getCreatedAt()) {
                $dates[] = $lastComment->getCreatedAt();
            }
        }

        // Retourner la date la plus récente
        usort($dates, fn($a, $b) => $b <=> $a);
        return $dates[0];
    }
}