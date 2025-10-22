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
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"status": "exact", "type": "iexact"})
 * @ApiFilter(BooleanFilter::class, properties={"status"})
 * @ApiFilter(OrderFilter::class, properties={"amount", "date"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=TransactionJetonRepository::class)
 */
class TransactionJeton
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"transactionJetonRead", "transactionJetonWrite"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="transactionJeton", cascade={"persist", "remove"})
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"transactionJetonRead", "transactionJetonWrite"})
     */
    private $user;

    /**
     * @ORM\Column(type="integer")
     * @Assert\NotBlank()
     * @Groups({"transactionJetonRead", "transactionJetonWrite"})
     */
    private $amount;

    /**
     * @ORM\Column(type="string", length=20)
     * @Groups({"transactionJetonRead", "transactionJetonWrite"})
     */
    private $type;

    /**
     * @ORM\Column(type="string", length=20)
     * @Groups({"transactionJetonRead", "transactionJetonWrite"})
     */
    private $status;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"transactionJetonRead"})
     */
    private $date;


    /**
     * @ORM\OneToOne(targetEntity=Payment::class, inversedBy="transaction")
     * @ORM\JoinColumn(nullable=false)
     */
    private $payment;

    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->date = new \DateTime();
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

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getAmount(): ?int
    {
        return $this->amount;
    }

    public function setAmount(int $amount): self
    {
        $this->amount = $amount;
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

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function getPayment(): ?Payment
    {
        return $this->payment;
    }

    public function setPayment(Payment $payment): self
    {
        $this->payment = $payment;
        return $this;
    }
}
