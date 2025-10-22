<?php

namespace App\Entity;

use App\Repository\BetRepository;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Annotation\ApiFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"status": "exact", "answered": "exact", "type": "exact"})
 * @ApiFilter(BooleanFilter::class, properties={"isValidated"})
 * @ApiFilter(OrderFilter::class, properties={"dateBet", "status", "answered", "deadline"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=BetRepository::class)
 * @ORM\EntityListeners({"App\EntityListener\BetCreationListener"})
 * @ORM\HasLifecycleCallbacks()
 */
class Bet
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"betRead", "betWrite"})
     */
    private $id;

    /**
     * Créateur du pari
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="createdBets")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"betRead", "betWrite"})
     */
    private $user;

    /**
     * Type de pari: "match" ou "custom"
     * @ORM\Column(type="string", length=20)
     * @Assert\Choice({"match", "custom"})
     * @Groups({"betRead", "betWrite"})
     */
    private $type = 'match';

    /**
     * Statut du pari
     * @ORM\Column(type="string", length=20)
     * @Assert\Choice({"open", "waiting_validation", "finished", "cancelled", "notstarted", "live", "postponed", "suspended"})
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $status = 'open';

    /**
     * Statut de réponse (pour rétrocompatibilité API)
     * @ORM\Column(type="string", length=20)
     * @Assert\Choice({"pending", "answered"})
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $answered = 'pending';

    /**
     * Date de création du pari
     * @ORM\Column(type="datetime")
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $dateBet;

    /**
     * Date limite pour participer/valider
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $deadline;

    /**
     * Date de réponse (rétrocompatibilité)
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $responseDate;

    /**
     * Montant de tokens (peut être utilisé pour autre chose)
     * @ORM\Column(type="integer")
     * @Groups({"betRead", "betWrite"})
     */
    private $tokenAmount;

    /**
     * Frais d'entrée fixe par joueur (10 tokens)
     * @ORM\Column(type="integer")
     * @Groups({"betRead"})
     */
    private $entryFee = 10;

    /**
     * Cagnotte totale
     * @ORM\Column(type="integer")
     * @Groups({"betRead"})
     */
    private $totalPot = 0;

    /**
     * Montant maximum pour paris custom
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"betRead", "betWrite"})
     */
    private $maxAmount;

    /**
     * Objectif du pari personnalisé (texte libre)
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"betRead", "betWrite"})
     */
    private $objective;

    /**
     * Validation du pari
     * @ORM\Column(type="boolean")
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $isValidated = false;

    /**
     * Date de validation
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $validatedAt;

    /**
     * Match associé (nullable pour paris custom)
     * @ORM\ManyToOne(targetEntity=Match::class, inversedBy="bets")
     * @ORM\JoinColumn(nullable=true)
     * @Groups({"betRead", "betWrite"})
     */
    private $match;

    /**
     * Résultat du match (pour calcul automatique)
     * @ORM\Column(type="string", length=50, nullable=true)
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $matchResult;

    /**
     * Notifications liées au pari
     * @ORM\OneToMany(targetEntity=Notification::class, mappedBy="bet", cascade={"remove"}, orphanRemoval=true)
     */
    private $notifications;

    /**
     * ID du gagnant
     * @ORM\Column(type="string", length=36, nullable=true)
     * @Groups({"betRead", "betWrite", "betUpdate"})
     */
    private $winner;

    /**
     * Participants du pari (système multi-joueurs)
     * @ORM\OneToMany(targetEntity=BetParticipant::class, mappedBy="bet", cascade={"persist", "remove"}, orphanRemoval=true)
     * @Groups({"betRead"})
     */
    private $participants;

    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->dateBet = new \DateTime();
        $this->notifications = new ArrayCollection();
        $this->participants = new ArrayCollection();
    }

    /**
     * @ORM\PrePersist
     */
    public function onPrePersist(): void
    {
        if ($this->dateBet === null) {
            $this->dateBet = new \DateTime();
        }
    }

    // Getters and Setters

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getAnswered(): ?string
    {
        return $this->answered;
    }

    public function setAnswered(string $answered): self
    {
        $this->answered = $answered;
        return $this;
    }

    public function getDateBet(): ?\DateTimeInterface
    {
        return $this->dateBet;
    }

    public function setDateBet(\DateTimeInterface $dateBet): self
    {
        $this->dateBet = $dateBet;
        return $this;
    }

    public function getDeadline(): ?\DateTimeInterface
    {
        return $this->deadline;
    }

    public function setDeadline(?\DateTimeInterface $deadline): self
    {
        $this->deadline = $deadline;
        return $this;
    }

    public function getResponseDate(): ?\DateTimeInterface
    {
        return $this->responseDate;
    }

    public function setResponseDate(?\DateTimeInterface $responseDate): self
    {
        $this->responseDate = $responseDate;
        return $this;
    }

    public function getTokenAmount(): ?int
    {
        return $this->tokenAmount;
    }

    public function setTokenAmount(int $tokenAmount): self
    {
        $this->tokenAmount = $tokenAmount;
        return $this;
    }

    public function getEntryFee(): ?int
    {
        return $this->entryFee;
    }

    public function setEntryFee(int $entryFee): self
    {
        $this->entryFee = $entryFee;
        return $this;
    }

    public function getTotalPot(): ?int
    {
        return $this->totalPot;
    }

    public function setTotalPot(int $totalPot): self
    {
        $this->totalPot = $totalPot;
        return $this;
    }

    public function getMaxAmount(): ?int
    {
        return $this->maxAmount;
    }

    public function setMaxAmount(?int $maxAmount): self
    {
        $this->maxAmount = $maxAmount;
        return $this;
    }

    public function getObjective(): ?string
    {
        return $this->objective;
    }

    public function setObjective(?string $objective): self
    {
        $this->objective = $objective;
        return $this;
    }

    public function getIsValidated(): ?bool
    {
        return $this->isValidated;
    }

    public function setIsValidated(bool $isValidated): self
    {
        $this->isValidated = $isValidated;
        return $this;
    }

    public function getValidatedAt(): ?\DateTimeInterface
    {
        return $this->validatedAt;
    }

    public function setValidatedAt(?\DateTimeInterface $validatedAt): self
    {
        $this->validatedAt = $validatedAt;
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

    public function getMatchResult(): ?string
    {
        return $this->matchResult;
    }

    public function setMatchResult(?string $matchResult): self
    {
        $this->matchResult = $matchResult;
        return $this;
    }

    public function getWinner(): ?string
    {
        return $this->winner;
    }

    public function setWinner(?string $winner): self
    {
        $this->winner = $winner;
        return $this;
    }

    /**
     * @return Collection|Notification[]
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): self
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications[] = $notification;
            $notification->setBet($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): self
    {
        if ($this->notifications->removeElement($notification)) {
            if ($notification->getBet() === $this) {
                $notification->setBet(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|BetParticipant[]
     */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    public function addParticipant(BetParticipant $participant): self
    {
        if (!$this->participants->contains($participant)) {
            $this->participants[] = $participant;
            $participant->setBet($this);
        }

        return $this;
    }

    public function removeParticipant(BetParticipant $participant): self
    {
        if ($this->participants->removeElement($participant)) {
            if ($participant->getBet() === $this) {
                $participant->setBet(null);
            }
        }

        return $this;
    }

    /**
     * Calculer la cagnotte totale
     */
    public function calculateTotalPot(): int
    {
        $total = $this->entryFee; // Frais du créateur
        
        foreach ($this->participants as $participant) {
            if ($participant->getHasPaid() && $participant->getStatus() === 'accepted') {
                $total += $this->entryFee;
            }
        }
        
        $this->totalPot = $total;
        return $total;
    }

    /**
     * Vérifier si le pari est expiré
     */
    public function isExpired(): bool
    {
        if ($this->deadline === null) {
            return false;
        }
        return $this->deadline < new \DateTime();
    }

    /**
     * Récupérer tous les participants qui ont accepté
     */
    public function getAcceptedParticipants(): array
    {
        return $this->participants->filter(function(BetParticipant $p) {
            return $p->getStatus() === 'accepted';
        })->toArray();
    }

    /**
     * Vérifier si un user est le créateur
     */
    public function isCreator(User $user): bool
    {
        return $this->user->getId() === $user->getId();
    }
}
