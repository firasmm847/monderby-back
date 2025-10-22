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
 * @ApiFilter(OrderFilter::class, properties={"name", "price", "jetonQuantity"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=PackRepository::class)
 */
class Pack
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"packRead", "packWrite"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Assert\NotBlank()
     * @Groups({"packRead", "packWrite"})
     */
    private $name;

    /**
     * @ORM\Column(type="integer")
     * @Assert\NotBlank()
     * @Groups({"packRead", "packWrite"})
     */
    private $jetonQuantity;

    /**
     * @ORM\Column(type="float")
     * @Assert\NotBlank()
     * @Groups({"packRead", "packWrite"})
     */
    private $price;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"packRead"})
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getJetonQuantity(): ?int
    {
        return $this->jetonQuantity;
    }

    public function setJetonQuantity(int $jetonQuantity): self
    {
        $this->jetonQuantity = $jetonQuantity;
        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getDateCreated(): ?\DateTimeInterface
    {
        return $this->dateCreated;
    }
}
