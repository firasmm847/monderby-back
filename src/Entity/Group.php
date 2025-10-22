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

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"name": "ipartial"})
 * @ApiFilter(BooleanFilter::class, properties={"isActive"})
 * @ApiFilter(OrderFilter::class, properties={"name", "dateCreated"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=GroupRepository::class)
 * @ORM\Table(name="groupe")
 */
class Group
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"groupRead", "groupWrite"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Assert\NotBlank()
     * @Groups({"groupRead", "groupWrite"})
     */
    private $name;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"groupRead", "groupWrite"})
     */
    private $isActive = true;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"groupRead"})
     */
    private $dateCreated;

    /**
     * Propriétaire du groupe
     * 
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="groupsOwned")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"groupRead", "groupWrite"})
     */
    private $owner;

    /**
     * @ORM\OneToMany(targetEntity=Bet::class, mappedBy="group", cascade={"remove"})
     * @Groups({"groupRead"})
     */
    private $bets;

    /**
     * @ORM\ManyToMany(targetEntity=User::class, inversedBy="groups")
     * @ORM\JoinTable(name="group_users",
     *      joinColumns={@ORM\JoinColumn(name="group_id", referencedColumnName="id")},
     *      inverseJoinColumns={@ORM\JoinColumn(name="user_id", referencedColumnName="id")}
     * )
     */
    private $users;

    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->dateCreated = new \DateTime();
        $this->bets = new ArrayCollection();
        $this->users = new ArrayCollection();
    }

    // Getters and Setters

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getDateCreated(): ?\DateTimeInterface
    {
        return $this->dateCreated;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): self
    {
        $this->owner = $owner;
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
            $bet->setGroup($this);
        }
        return $this;
    }

    public function removeBet(Bet $bet): self
    {
        if ($this->bets->removeElement($bet)) {
            // set the owning side to null (unless already changed)
            if ($bet->getGroup() === $this) {
                $bet->setGroup(null);
            }
        }
        return $this;
    }

    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): self
    {
        if (!$this->users->contains($user)) {
            $this->users[] = $user;
        }
        return $this;
    }

    public function removeUser(User $user): self
    {
        $this->users->removeElement($user);
        return $this;
    }
}
