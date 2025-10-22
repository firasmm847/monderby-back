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
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"parrain.email": "iexact", "filleul.email": "iexact"})
 * @ApiFilter(BooleanFilter::class, properties={"isConfirmed"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=ParrainageRepository::class)
 */
class Parrainage
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"parrainageRead", "parrainageWrite"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="parrainages")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"parrainageRead", "parrainageWrite"})
     */
    private $parrain;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="parrainagesRecus")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"parrainageRead", "parrainageWrite"})
     */
    private $filleul;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"parrainageRead", "parrainageWrite"})
     */
    private $isConfirmed = false;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"parrainageRead"})
     */
    private $dateCreated;

    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->dateCreated = new \DateTime();
    }

    // Getters and Setters

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getParrain(): ?User
    {
        return $this->parrain;
    }

    public function setParrain(?User $parrain): self
    {
        $this->parrain = $parrain;
        return $this;
    }

    public function getFilleul(): ?User
    {
        return $this->filleul;
    }

    public function setFilleul(?User $filleul): self
    {
        $this->filleul = $filleul;
        return $this;
    }

    public function isConfirmed(): ?bool
    {
        return $this->isConfirmed;
    }

    public function setIsConfirmed(bool $isConfirmed): self
    {
        $this->isConfirmed = $isConfirmed;
        return $this;
    }

    public function getDateCreated(): ?\DateTimeInterface
    {
        return $this->dateCreated;
    }
}
