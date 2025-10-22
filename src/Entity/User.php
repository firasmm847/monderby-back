<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Annotation\ApiProperty;
use ApiPlatform\Core\Annotation\ApiFilter;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\HttpFoundation\Request;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"fullName": "ipartial", "email": "iexact", "gender": "exact", "givenName": "ipartial", "familyName": "ipartial"})
 * @ApiFilter(BooleanFilter::class, properties={"isEnabled", "isBanned"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "isBanned", "isEnabled", "email", "givenName", "familyName", "fullName"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=UserRepository::class)
 * @UniqueEntity(fields = {"email"}, message="There is already an account with this email")
 * @Assert\Expression(
 *     "this.getPlainPassword() == null or (this.getPlainPassword() != null and this.getOldPassword() != null)",
 *      message = "user.put.oldpassword_change_password",
 *      groups = {"userUpdate"}
 * )
 * @Vich\Uploadable
 */
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"userRead", "userBasic"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"userRead", "userWrite", "userBasic"})
     */
    private $email;

    /**
     * @var string|null An image of the item. This can be a \[\[URL\]\] or a fully described \[\[ImageObject\]\].
     *
     * @ApiProperty(iri="http://schema.org/image")
     * @ORM\Column(name="image", type="string", length=255, nullable=true)
     * @Groups({"userRead", "userWrite", "userMiniRead", "userUpdate"})
     */
    protected $image;

    /**
     * @var string
     * @Groups({"userRead", "userMiniRead", "userBasic"})
     */
    private $imageUrl;

    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"imageAttach"})
     * @Vich\UploadableField(mapping="profils_media", fileNameProperty="image")
     * @Assert\File(
     * maxSize="10000k",
     * maxSizeMessage="Le fichier excède 1000Ko.",
     * mimeTypes={"image/png", "image/jpeg", "image/jpg", "image/svg+xml", "image/gif"},
     * mimeTypesMessage= "formats autorisés: png, jpeg, jpg, svg, gif"
     * )
     *
     * @var File
     */
    private $imageFile;

   /**
     * @var string|null Gender of the person. While http://schema.org/Male and http://schema.org/Female may be used, text strings are also acceptable for people who do not identify as a binary gender.
     *
     * @ApiProperty(iri="http://schema.org/gender")
     * @Assert\Choice({"Male", "Female"})
     * @ORM\Column(name="gender", type="string", length=20, nullable=true)
     * @Groups({"userRead", "userWrite", "userMiniRead", "userUpdate"})
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"Male", "Female"},
     *             "example"="Male"
     *         }
     *     }
     * )
     */
    protected $gender;

    /**
     * @var string|null Given name. In the U.S., the first name of a Person. This can be used along with familyName instead of the name property.
     *
     * @ORM\Column(name="givenName", type="string", length=255, nullable=true)
     * @ApiProperty(iri="http://schema.org/givenName")
     * @Groups({"userRead", "userWrite", "userMiniRead", "userUpdate", "filegenericMiniRead", "userBasic"})
     */
    private $givenName;

    /**
     * @var string|null Family name. In the U.S., the last name of an Person. This can be used along with givenName instead of the name property.
     *
     * @ORM\Column(name="familyName", type="string", length=255, nullable=true)
     * @ApiProperty(iri="http://schema.org/familyName")
     * @Groups({"userRead", "userWrite", "userMiniRead", "userUpdate", "filegenericMiniRead", "userBasic"})
     */
    private $familyName;

    /**
     * @ORM\Column(name="fullname", type="string", length=255, nullable=true)
     * @Groups({"userRead", "userMiniRead", "filegenericMiniRead", "userBasic"})
     */
    private $fullName;

    /**
     * @var
     * @Assert\Choice(callback="getAvailableCountries")
     * @ORM\Column(name="country", type="string", length=255, nullable=true)
     * @Groups({"userRead", "userWrite", "userUpdate", "userAdminRead"})
     */
    protected $country;

    /**
     * @ORM\Column(name="is_enabled", type="boolean", nullable=true)
     * @Groups({"userAdminMiniRead", "userAdminRead", "userAdminUpdate", "userExtraRead"})
     */
    private $isEnabled;

    /**
     * @ORM\Column(name="is_banned", type="boolean", nullable=true)
     * @Groups({"userAdminMiniRead", "userAdminRead", "userAdminUpdate", "userExtraRead"})
     */
    private $isBanned;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"userWrite", "userUpdate"})
     */
    private $password;

    /**
     * @var string
     * @Groups({"userWrite", "login", "userUpdate"})
     * @Assert\Length(max=4096, groups={"userWrite"})
     * @Assert\NotBlank(groups={"userWrite"})
     * @Assert\Length(
     *      min = 6,
     *      max = 25,
     *      minMessage = "Votre mot de passe doit contenir au moins {{ limit }} caractères",
     *      maxMessage = "Votre mot de passe ne peut pas dépasser plus de {{ limit }} caractères"
     * )
     */
    private $plainPassword;

    /**
     * @var string
     * @Groups({"userUpdate", "userWrite"})
     */
    private $oldPassword;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userAdminRead"})
     */
    private $passwordResetToken;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userAdminRead"})
     */
    private $passwordResetExpiresAt;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userUpdate", "userWrite"})
     */
    private $confirmationToken;


    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userUpdate", "userWrite"})
     */
    private $pushToken;


    /**
     * @ORM\Column(type="string", length=30, nullable=true)
     * @Groups({"userUpdate", "userWrite"})
     */
    private $platform;

    /**
     * @ORM\Column(type="integer", options={"default": 0})
     * @Groups({"userUpdate", "userWrite"})
     */
    private $tokens;

    /**
     * @ORM\Column(type="json")
     * @Groups({"userRead", "userWrite"})
     */
    private array $roles = [];

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userRead", "userWrite"})
     */
    private $dateCreated;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userAdminMiniRead", "userAdminRead", "userMiniRead", "userAdminUpdate", "userExtraRead"})
     */
    private $updatedAt;

    /**
     * @ORM\ManyToMany(targetEntity=Group::class, mappedBy="users")
     */
    private $groups;

    /**
     * @ORM\OneToMany(targetEntity=Group::class, mappedBy="owner")
     */
    private $groupsOwned;

    /**
     * @ORM\OneToMany(targetEntity=Bet::class, mappedBy="user")
     */
    private $createdBets;

    /**
     * @ORM\OneToMany(targetEntity=Bet::class, mappedBy="invitedUser")
     */
    private $invitedBets;

    /**
     * @ORM\OneToMany(targetEntity=Parrainage::class, mappedBy="parrain")
     */
    private $parrainages;

    /**
     * @ORM\OneToMany(targetEntity=Parrainage::class, mappedBy="filleul")
     */
    private $parrainagesRecus;

    /**
     * @ORM\OneToMany(targetEntity=Payment::class, mappedBy="user")
     */
    private $payments;

    /**
     * @ORM\OneToMany(targetEntity=Notification::class, mappedBy="user")
     */
    private $notifications;

    /**
     * @ORM\OneToMany(targetEntity=TransactionJeton::class, mappedBy="user")
     * @Groups({"paymentRead", "paymentWrite"})
     */
    private $transactionJeton;

    /**
     * Le code de parrainage unique du user (généré automatiquement)
     * @ORM\Column(type="string", length=20, unique=true, nullable=true)
     * @Groups({"userWrite", "userRead"})
     */
    private $referralCode;

    /**
     * Le code utilisé par ce user à l'inscription (code de son parrain)
     * @ORM\Column(type="string", length=20, nullable=true)
     * @Groups({"userWrite", "userRead"})
     */
    private $usedReferralCode;

    /**
     * Utilisateurs parrainés par ce user
     * @ORM\OneToMany(targetEntity=User::class, mappedBy="sponsor")
     */
    private $referredUsers;

    /**
     * Le user qui a parrainé ce user
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="referredUsers")
     * @ORM\JoinColumn(name="sponsor_id", referencedColumnName="id", onDelete="SET NULL")
     */
    private $sponsor;


    public function __construct()
    {
        // Générer l'UUID lors de la création de l'utilisateur
        $this->id = Uuid::uuid4()->toString();
        $this->groups = new ArrayCollection();
        $this->groupsOwned = new ArrayCollection();
        $this->createdBets = new ArrayCollection();
        $this->invitedBets = new ArrayCollection();
        $this->parrainages = new ArrayCollection();
        $this->parrainagesRecus = new ArrayCollection();
        $this->payments = new ArrayCollection();
        $this->notifications = new ArrayCollection();
        $this->transactionJeton = new ArrayCollection();
        $this->referredUsers = new ArrayCollection();
        $request = Request::createFromGlobals();
        if (null !== $request->files->get('imageFile')) {
            $this->setImageFile($request->files->get('imageFile'));
        }
    }

    // Paris créés par cet utilisateur
    public function getCreatedBets(): Collection
    {
        return $this->createdBets;
    }

    public function addCreatedBet(Bet $bet): self
    {
        if (!$this->createdBets->contains($bet)) {
            $this->createdBets[] = $bet;
            $bet->setUser($this);
        }
        return $this;
    }

    public function removeCreatedBet(Bet $bet): self
    {
        if ($this->createdBets->removeElement($bet)) {
            if ($bet->getUser() === $this) {
                $bet->setUser(null);
            }
        }
        return $this;
    }

    // Paris où cet utilisateur est invité
    public function getInvitedBets(): Collection
    {
        return $this->invitedBets;
    }

    public function addInvitedBet(Bet $bet): self
    {
        if (!$this->invitedBets->contains($bet)) {
            $this->invitedBets[] = $bet;
            $bet->setInvitedUser($this);
        }
        return $this;
    }

    public function removeInvitedBet(Bet $bet): self
    {
        if ($this->invitedBets->removeElement($bet)) {
            if ($bet->getInvitedUser() === $this) {
                $bet->setInvitedUser(null);
            }
        }
        return $this;
    }

    // Méthode utilitaire pour récupérer tous les paris d'un utilisateur
    public function getAllBets(): array
    {
        return array_merge(
            $this->createdBets->toArray(),
            $this->invitedBets->toArray()
        );
    }

    public function getImageUrl()
    {
        // return $this->image ? "/media/cache/resolve/thumbnail/media/profil/".$this->image : $this->image;
        return $this->image ? "/media/profil/".$this->image : $this->image;
    }

    public function setImageFile(?File $image = null): void
    {
        $this->imageFile = $image;

        if (null !== $image) {
            // It is required that at least one field changes if you are using doctrine
            // otherwise the event listeners won't be called and the file is lost
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function setImage(?string $image): void
    {
        $this->image = $image;
    }

    public function getImage(): ?string
    {
        return $this->image; //? "/media/facedoc/".$this->image : $this->image;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function setEmail(string $email)
    {
        $this->email = $email;

        return $this;
    }

    /**
     * Get gender.
     *
     * @return string
     */
    public function getGender()
    {
        return $this->gender;
    }

    public function setGivenName(?string $givenName): void
    {
        $this->givenName = $givenName;
        $this->updateFullName();
    }

    public function getGivenName(): ?string
    {
        return $this->givenName;
    }

    public function setFamilyName(?string $familyName): void
    {
        $this->familyName = $familyName;
        $this->updateFullName();
    }

    private function updateFullName(): void
    {
        $this->fullName = trim("{$this->givenName} {$this->familyName}");
    }

    public function getFamilyName(): ?string
    {
        return $this->familyName;
    }

    public function setFullName(?string $fullName): void
    {
        $this->fullName = $fullName;
    }

    public function getFullName(): ?string
    {
        return $this->fullName;
    }

    /**
     * Set country.
     *
     * @param string $country
     *
     * @return User
     */
    public function setCountry($country)
    {
        $this->country = $country;

        return $this;
    }

    /**
     * Get country.
     *
     * @return string
     */
    public function getCountry()
    {
        return $this->country;
    }

    /**
     * Get array of available types.
     *
     * @return array
     */
    public static function getAvailableCountries()
    {
        return [
            'AF','AX','AL','DZ','AS','AD','AO','AI','AQ','AG','AR','AM','AW','AU','AT','AZ','BS','BH','BD',
            'BB','BY','BE','BZ','BJ','BM','BT','BO','BA','BW','BV','BR','IO','BN','BG','BF','BI','KH','CM',
            'CA','CV','KY','CF','TD','CL','CN','CX','CC','CO','KM','CG','CD','CK','CR','CI','HR','CU','CY',
            'CZ','DK','DJ','DM','DO','EC','EG','SV','GQ','ER','EE','ET','FK','FO','FJ','FI','FR','GF','PF',
            'TF','GA','GM','GE','DE','GH','GI','GR','GL','GD','GP','GU','GT','GG','GN','GW','GY','HT','HM',
            'VA','HN','HK','HU','IS','IN','ID','IR','IQ','IE','IM','IL','IT','JM','JP','JE','JO','KZ','KE',
            'KI','KR','KW','KG','LA','LV','LB','LS','LR','LY','LI','LT','LU','MO','MK','MG','MW','MY','MV',
            'ML','MT','MH','MQ','MR','MU','YT','MX','FM','MD','MC','MN','ME','MS','MA','MZ','MM','NA','NR',
            'NP','NL','AN','NC','NZ','NI','NE','NG','NU','NF','MP','NO','OM','PK','PW','PS','PA','PG','PY',
            'PE','PH','PN','PL','PT','PR','QA','RE','RO','RU','RW','BL','SH','KN','LC','MF','PM','VC','WS',
            'SM','ST','SA','SN','RS','SC','SL','SG','SK','SI','SB','SO','ZA','GS','ES','LK','SD','SR','SJ',
            'SZ','SE','CH','SY','TW','TJ','TZ','TH','TL','TG','TK','TO','TT','TN','TR','TM','TC','TV','UG',
            'UA','AE','GB','US','UM','UY','UZ','VU','VE','VN','VG','VI','WF','EH','YE','ZM','ZW'
        ];
    }

    /**
     * @return mixed
     */
    public function getIsBanned()
    {
        return $this->isBanned;
    }

    /**
     * @param mixed $isBanned
     */
    public function setIsBanned($isBanned)
    {
        $this->isBanned = $isBanned;
    }

    /**
     * @return mixed
     */
    public function getIsEnabled()
    {
        return $this->isEnabled;
    }

    /**
     * @param mixed $isEnabled
     */
    public function setIsEnabled($isEnabled)
    {
        $this->isEnabled = $isEnabled;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword()
    {
        return $this->plainPassword;
    }

    public function setPlainPassword($password)
    {
        $this->plainPassword = $password;
    }

    /**
     * @return mixed
     */
    public function getPasswordResetToken()
    {
        return $this->passwordResetToken;
    }

    /**
     * @param mixed $passwordResetToken
     */
    public function setPasswordResetToken($passwordResetToken)
    {
        $this->passwordResetToken = $passwordResetToken;
    }

    /**
     * @return mixed
     */
    public function getPasswordResetExpiresAt()
    {
        return $this->passwordResetExpiresAt;
    }

    /**
     * @param mixed $passwordResetExpiresAt
     */
    public function setPasswordResetExpiresAt($passwordResetExpiresAt)
    {
        $this->passwordResetExpiresAt = $passwordResetExpiresAt;
    }

    public function getTokens()
    {
        return $this->tokens;
    }

    public function setTokens(int $tokens)
    {
        if ($tokens < 0) {
            throw new \InvalidArgumentException('Le nombre de jetons ne peut pas être négatif');
        }
        $this->tokens = $tokens;
        return $this;
    }

    public function getOldPassword()
    {
        return $this->oldPassword;
    }

    public function setOldPassword($oldPassword)
    {
        $this->oldPassword = $oldPassword;
    }

    /**
     * @return mixed
     */
    public function getConfirmationToken()
    {
        return $this->confirmationToken;
    }

    /**
     * @param mixed $confirmationToken
     */
    public function setConfirmationToken($confirmationToken)
    {
        $this->confirmationToken = $confirmationToken;
    }


    /**
     * @return mixed
     */
    public function getPushToken()
    {
        return $this->pushToken;
    }

    /**
     * @param mixed $pushToken
     */
    public function setPushToken($pushToken)
    {
        $this->pushToken = $pushToken;
    }


    /**
     * @return mixed
     */
    public function getPlatform()
    {
        return $this->platform;
    }

    /**
     * @param mixed $platform
     */
    public function setPlatform($platform)
    {
        $this->platform = $platform;
    }

    /**
     * Set updatedAt.
     *
     * @param \DateTime $updatedAt
     *
     * @return User
     */
    public function setUpdatedAt($updatedAt)
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * Get updatedAt.
     *
     * @return \DateTime
     */
    public function getUpdatedAt()
    {
        return $this->updatedAt;
    }

    public function getDateCreated()
    {
        return $this->dateCreated;
    }

    public function setDateCreated($dateCreated)
    {
        $this->dateCreated = $dateCreated;

        return $this;
    }

    public function getRoles(): array
    {
        // Chaque utilisateur doit avoir au moins le rôle "ROLE_USER"
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function eraseCredentials(): void
    {
        // Supprimer les données sensibles si nécessaire
    }

    public function getUsername(): string
    {
        return $this->email;
    }

    public function getSalt(): ?string
    {
        // Retourne null si tu n'utilises pas de mécanisme spécifique pour le salt
        return null;
    }

    public function getGroups()
    {
        return $this->groups;
    }

    /**
     * @return Collection<int, Parrainage>
     */
    public function getParrainages()
    {
        return $this->parrainages;
    }

    public function addParrainage(Parrainage $parrainage)
    {
        if (!$this->parrainages->contains($parrainage)) {
            $this->parrainages[] = $parrainage;
            $parrainage->setParrain($this);
        }

        return $this;
    }

    public function removeParrainage(Parrainage $parrainage)
    {
        if ($this->parrainages->removeElement($parrainage)) {
            if ($parrainage->getParrain() === $this) {
                $parrainage->setParrain(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Parrainage>
     */
    public function getParrainagesRecus()
    {
        return $this->parrainagesRecus;
    }

    public function addParrainageRecu(Parrainage $parrainage)
    {
        if (!$this->parrainagesRecus->contains($parrainage)) {
            $this->parrainagesRecus[] = $parrainage;
            $parrainage->setFilleul($this);
        }

        return $this;
    }

    public function removeParrainageRecu(Parrainage $parrainage)
    {
        if ($this->parrainagesRecus->removeElement($parrainage)) {
            if ($parrainage->getFilleul() === $this) {
                $parrainage->setFilleul(null);
            }
        }

        return $this;
    }

    public function getPayments()
    {
        return $this->payments;
    }

    public function addPayment(Payment $payment)
    {
        if (!$this->payments->contains($payment)) {
            $this->payments[] = $payment;
            $payment->setUser($this);
        }

        return $this;
    }

    public function removePayment(Payment $payment)
    {
        if ($this->payments->removeElement($payment)) {
            if ($payment->getUser() === $this) {
                $payment->setUser(null);
            }
        }

        return $this;
    }

    

    public function getNotifications()
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification)
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications[] = $notification;
            $notification->setUser($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification)
    {
        if ($this->notifications->removeElement($notification)) {
            if ($notification->getUser() === $this) {
                $notification->setUser(null);
            }
        }

        return $this;
    }

    public function getTransactionJeton()
    {
        return $this->transactionJeton;
    }

    public function setTransactionJeton(?TransactionJeton $transactionJeton)
    {
        $this->transactionJeton = $transactionJeton;
        return $this;
    }

    public function getReferralCode()
    {
        return $this->referralCode;
    }

    public function setReferralCode($referralCode)
    {
        $this->referralCode = $referralCode;
        return $this;
    }

    public function getUsedReferralCode()
    {
        return $this->usedReferralCode;
    }

    public function setUsedReferralCode($usedReferralCode)
    {
        $this->usedReferralCode = $usedReferralCode;
    }


    /**
     * @return Collection<int, Group>
     */
    public function getGroupsOwned(): Collection
    {
        return $this->groupsOwned;
    }

    public function addGroupOwned(Group $group): self
    {
        if (!$this->groupsOwned->contains($group)) {
            $this->groupsOwned[] = $group;
            $group->setOwner($this);
        }

        return $this;
    }

    public function removeGroupOwned(Group $group): self
    {
        if ($this->groupsOwned->removeElement($group)) {
            // set the owning side to null (unless already changed)
            if ($group->getOwner() === $this) {
                $group->setOwner(null);
            }
        }

        return $this;
    }

    /*public function __toString()
    {
        return $this->givenName.' '.$this->familyName;
    }*/
}
