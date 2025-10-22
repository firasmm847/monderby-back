<?php

namespace App\Entity;

use App\Repository\BetParticipantRepository;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @ORM\Entity(repositoryClass=BetParticipantRepository::class)
 * @ORM\HasLifecycleCallbacks()
 */
class BetParticipant
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @Groups({"participantRead", "betRead"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=Bet::class, inversedBy="participants")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     * @Groups({"participantRead", "participantWrite"})
     */
    private $bet;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="betParticipations")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"participantRead", "participantWrite", "betRead"})
     */
    private $user;

    /**
     * Choix du participant
     * Pour matchs: "1", "X", "2"
     * Pour custom: texte libre ou null
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"participantRead", "participantWrite", "betRead"})
     */
    private $choice;

    /**
     * A payé les 10 tokens
     * @ORM\Column(type="boolean")
     * @Groups({"participantRead", "participantWrite", "betRead"})
     */
    private $hasPaid = false;

    /**
     * Date d'acceptation
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"participantRead", "betRead"})
     */
    private $acceptedAt;

    /**
     * Statut: pending, accepted, refused
     * @ORM\Column(type="string", length=20)
     * @Assert\Choice({"pending", "accepted", "refused"})
     * @Groups({"participantRead", "participantWrite", "betRead"})
     */
    private $status = 'pending';

    /**
     * Date d'invitation
     * @ORM\Column(type="datetime")
     * @Groups({"participantRead", "betRead"})
     */
    private $invitedAt;

    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->invitedAt = new \DateTime();
    }

    /**
     * @ORM\PrePersist
     */
    public function onPrePersist(): void
    {
        if ($this->invitedAt === null) {
            $this->invitedAt = new \DateTime();
        }
    }

    // Getters and Setters

    public function getId(): ?string
    {
        return $this->id;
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

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getChoice(): ?string
    {
        return $this->choice;
    }

    public function setChoice(?string $choice): self
    {
        $this->choice = $choice;
        return $this;
    }

    public function getHasPaid(): ?bool
    {
        return $this->hasPaid;
    }

    public function setHasPaid(bool $hasPaid): self
    {
        $this->hasPaid = $hasPaid;
        return $this;
    }

    public function getAcceptedAt(): ?\DateTimeInterface
    {
        return $this->acceptedAt;
    }

    public function setAcceptedAt(?\DateTimeInterface $acceptedAt): self
    {
        $this->acceptedAt = $acceptedAt;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getInvitedAt(): ?\DateTimeInterface
    {
        return $this->invitedAt;
    }

    public function setInvitedAt(\DateTimeInterface $invitedAt): self
    {
        $this->invitedAt = $invitedAt;
        return $this;
    }
}