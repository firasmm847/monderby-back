<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Annotation\ApiProperty;
use ApiPlatform\Core\Annotation\ApiFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\DateFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"status": "exact", "league": "exact"})
 * @ApiFilter(BooleanFilter::class, properties={"isFinished"})
 * @ApiFilter(OrderFilter::class, properties={"date", "league"}, arguments={"orderParameterName"="order"})
 * @ApiFilter(DateFilter::class, properties={"date"})
 * @ORM\Entity(repositoryClass=App\Repository\MatchRepository::class)
 * @ORM\Table(name="matchoff")
 */
class Match
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=League::class)
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $league;

    /**
     * @ORM\ManyToOne(targetEntity=Team::class, inversedBy="homeMatches")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $homeTeam;

    /**
     * @ORM\ManyToOne(targetEntity=Team::class, inversedBy="awayMatches")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $awayTeam;

    /**
     * @ORM\Column(type="datetime")
     * @Assert\NotBlank()
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $date;

    /**
     * @ORM\Column(type="string", length=20)
     * @Assert\Choice({"notstarted", "live", "finished", "postponed", "suspended"})
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $status = 'notstarted';

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $isFinished = false;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $homeScore;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"matchRead", "matchWrite", "matchBasic"})
     */
    private $awayScore;

    /**
     * @ORM\ManyToMany(targetEntity=Bet::class, mappedBy="matches")
     */
    private $bets;


    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->bets = new ArrayCollection();
    }

    // Getters and Setters

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getLeague()
    {
        return $this->league;
    }

    public function setLeague($league): self
    {
        $this->league = $league;
        return $this;
    }

    public function getHomeTeam()
    {
        return $this->homeTeam;
    }

    public function setHomeTeam($homeTeam): self
    {
        $this->homeTeam = $homeTeam;
        return $this;
    }

    public function getAwayTeam()
    {
        return $this->awayTeam;
    }

    public function setAwayTeam($awayTeam): self
    {
        $this->awayTeam = $awayTeam;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;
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

    public function isFinished(): ?bool
    {
        return $this->isFinished;
    }

    public function setIsFinished(bool $isFinished): self
    {
        $this->isFinished = $isFinished;
        return $this;
    }

    public function getHomeScore(): ?int
    {
        return $this->homeScore;
    }

    public function setHomeScore(?int $homeScore): self
    {
        $this->homeScore = $homeScore;
        return $this;
    }

    public function getAwayScore(): ?int
    {
        return $this->awayScore;
    }

    public function setAwayScore(?int $awayScore): self
    {
        $this->awayScore = $awayScore;
        return $this;
    }

    /**
     * @return Collection|Bet[]
     */
    public function getBets(): Collection
    {
        return $this->bets;
    }

    public function addBet(Bet $bet): self
    {
        if (!$this->bets->contains($bet)) {
            $this->bets[] = $bet;
            $bet->addMatch($this);
        }

        return $this;
    }

    public function removeBet(Bet $bet): self
    {
        if ($this->bets->removeElement($bet)) {
            $bet->removeMatch($this);
        }

        return $this;
    }
}