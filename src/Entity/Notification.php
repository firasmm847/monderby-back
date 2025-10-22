<?php
// src/Entity/Notification.php

namespace App\Entity;

use App\Repository\NotificationRepository;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Annotation\ApiProperty;
use ApiPlatform\Core\Annotation\ApiFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"type": "exact", "user": "exact", "usernotified": "exact"})
 * @ApiFilter(BooleanFilter::class, properties={"type"})
 * @ApiFilter(OrderFilter::class, properties={"date"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=NotificationRepository::class)
 * @ORM\HasLifecycleCallbacks()
 */
class Notification
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @Groups({"notificationRead"})
     */
    private $id;

    /**
     * Utilisateur qui reçoit la notification
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="notifications")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"notificationRead"})
     */
    private $recipient;

    /**
     * Utilisateur qui a déclenché la notification
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="notifications")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"notificationRead"})
     */
    private $sender;

    /**
     * Type de notification
     * @ORM\Column(type="string", length=50)
     * @Assert\Choice({"bet_invitation", "bet_accepted", "bet_refused", "bet_modified", "bet_cancelled", "match_result"})
     * @Groups({"notificationRead"})
     */
    private $type;

    /**
     * Titre de la notification
     * @ORM\Column(type="string", length=255)
     * @Groups({"notificationRead"})
     */
    private $title;

    /**
     * Message de la notification
     * @ORM\Column(type="text")
     * @Groups({"notificationRead"})
     */
    private $message;

    /**
     * Pari lié à la notification
     * @ORM\ManyToOne(targetEntity=Bet::class)
     * @ORM\JoinColumn(nullable=true, onDelete="CASCADE")
     * @Groups({"notificationRead"})
     */
    private $bet;

    /**
     * Match lié (pour résultats)
     * @ORM\ManyToOne(targetEntity=Match::class)
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"notificationRead"})
     */
    private $match;

    /**
     * Est-ce que la notification a été lue
     * @ORM\Column(type="boolean")
     * @Groups({"notificationRead"})
     */
    private $isRead = false;

    /**
     * Date de création
     * @ORM\Column(type="datetime")
     * @Groups({"notificationRead"})
     */
    private $createdAt;

    /**
     * Date de lecture
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"notificationRead"})
     */
    private $readAt;

    /**
     * Icône de la notification
     * @ORM\Column(type="string", length=50, nullable=true)
     * @Groups({"notificationRead"})
     */
    private $icon;

    /**
     * Données supplémentaires (JSON)
     * @ORM\Column(type="json", nullable=true)
     * @Groups({"notificationRead"})
     */
    private $metadata = [];

    /**
     * @ORM\OneToOne(targetEntity=TransactionJeton::class, mappedBy="payment", cascade={"persist", "remove"})
     */
    private $transaction;

    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->createdAt = new \DateTime();
    }

    /**
     * @ORM\PrePersist
     */
    public function onPrePersist(): void
    {
        if ($this->createdAt === null) {
            $this->createdAt = new \DateTime();
        }
    }

    // Getters and Setters

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getRecipient(): ?User
    {
        return $this->recipient;
    }

    public function setRecipient(?User $recipient): self
    {
        $this->recipient = $recipient;
        return $this;
    }

    public function getSender(): ?User
    {
        return $this->sender;
    }

    public function setSender(?User $sender): self
    {
        $this->sender = $sender;
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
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

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
        return $this;
    }

    public function getBet(): ?Bet
    {
        return $this->bet;
    }

    public function setBet(?Bet $bet): self
    {
        $this->bet = $bet;
        return $this;
    }

    public function getMatch(): ?Match
    {
        return $this->match;
    }

    public function setMatch(?Match $match): self
    {
        $this->match = $match;
        return $this;
    }

    public function getIsRead(): ?bool
    {
        return $this->isRead;
    }

    public function setIsRead(bool $isRead): self
    {
        $this->isRead = $isRead;
        
        if ($isRead && $this->readAt === null) {
            $this->readAt = new \DateTime();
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

    public function getReadAt(): ?\DateTimeInterface
    {
        return $this->readAt;
    }

    public function setReadAt(?\DateTimeInterface $readAt): self
    {
        $this->readAt = $readAt;
        return $this;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(?string $icon): self
    {
        $this->icon = $icon;
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    /**
     * Ajouter une métadonnée
     */
    public function addMetadata(string $key, $value): self
    {
        $metadata = $this->metadata ?? [];
        $metadata[$key] = $value;
        $this->metadata = $metadata;
        return $this;
    }
}