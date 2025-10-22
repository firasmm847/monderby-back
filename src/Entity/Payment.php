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
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"status": "exact", "stripeId": "iexact"})
 * @ApiFilter(BooleanFilter::class, properties={"status"})
 * @ApiFilter(OrderFilter::class, properties={"amount", "date"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=PaymentRepository::class)
 */
class Payment
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"paymentRead", "paymentWrite"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="payments")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"paymentRead", "paymentWrite"})
     */
    private $user;

    /**
     * @ORM\Column(type="float")
     * @Assert\NotBlank()
     * @Groups({"paymentRead", "paymentWrite"})
     */
    private $amount;

    /**
     * @ORM\Column(type="string", length=20)
     * @Groups({"paymentRead", "paymentWrite"})
     */
    private $status;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"paymentRead", "paymentWrite"})
     */
    private $stripeId;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"paymentRead"})
     */
    private $date;

    /**
     * @ORM\OneToOne(targetEntity=TransactionJeton::class, mappedBy="payment", cascade={"persist", "remove"})
     */
    private $transaction;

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

    public function getAmount(): ?float
    {
        return $this->amount;
    }

    public function setAmount(float $amount): self
    {
        $this->amount = $amount;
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

    public function getStripeId(): ?string
    {
        return $this->stripeId;
    }

    public function setStripeId(?string $stripeId): self
    {
        $this->stripeId = $stripeId;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    

    public function getTransaction(): ?TransactionJeton
    {
        return $this->transaction;
    }

    public function setTransaction(TransactionJeton $transaction): self
    {
        // set the owning side of the relation if necessary
        if ($transaction->getPayment() !== $this) {
            $transaction->setPayment($this);
        }
        $this->transaction = $transaction;

        return $this;
    }
}
