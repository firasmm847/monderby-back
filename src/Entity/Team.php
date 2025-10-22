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
use Symfony\Component\HttpFoundation\Request;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\HttpFoundation\File\File;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"name": "ipartial", "country": "ipartial", "league": "exact"})
 * @ApiFilter(BooleanFilter::class, properties={"isActive"})
 * @ApiFilter(OrderFilter::class, properties={"name", "country"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=TeamRepository::class)
 * @Vich\Uploadable
 */
class Team
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"teamRead", "teamBasic", "teamWrite"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Assert\NotBlank()
     * @Groups({"teamRead", "teamBasic", "teamWrite"})
     */
    private $name;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"teamRead", "teamBasic", "teamWrite"})
     */
    private $country;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"teamRead", "teamBasic", "teamWrite"})
     */
    private $isActive = true;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"teamRead", "teamBasic"})
     */
    private $dateCreated;

    /**
     * @var string|null An image of the item. This can be a \[\[URL\]\] or a fully described \[\[ImageObject\]\].
     *
     * @ApiProperty(iri="http://schema.org/image")
     * @ORM\Column(name="image", type="string", length=255, nullable=true)
     * @Groups({"teamRead", "teamWrite", "teamUpdate", "teamBasic"})
     */
    protected $image;

    /**
     * @var string
     * @Groups({"teamRead", "teamWrite", "teamBasic"})
     */
    private $imageUrl;

    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"imageAttach"})
     * @Vich\UploadableField(mapping="teams_media", fileNameProperty="image")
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
     * @ORM\ManyToOne(targetEntity=League::class, inversedBy="teams")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"teamRead", "teamWrite"})
     */
    private $league;

    /**
     * @ORM\OneToMany(targetEntity=Match::class, mappedBy="homeTeam")
     */
    private $homeMatches;

    /**
     * @ORM\OneToMany(targetEntity=Match::class, mappedBy="awayTeam")
     */
    private $awayMatches;

    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->dateCreated = new \DateTime();
        $this->homeMatches = new ArrayCollection();
        $this->awayMatches = new ArrayCollection();
        $request = Request::createFromGlobals();
        if (null !== $request->files->get('imageFile')) {
            $this->setImageFile($request->files->get('imageFile'));
        }
        
    }

    // Getters and Setters

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getImageUrl()
    {
        // return $this->image ? "/media/cache/resolve/thumbnail/media/profil/".$this->image : $this->image;
        return $this->image ? "/media/league/".$this->image : $this->image;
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(string $country): self
    {
        $this->country = $country;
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

    public function getLeague(): ?League
    {
        return $this->league;
    }

    public function setLeague(?League $league): self
    {
        $this->league = $league;

        return $this;
    }

    /**
     * @return Collection|Match[]
     */
    public function getHomeMatches(): Collection
    {
        return $this->homeMatches;
    }

    public function addHomeMatch(Match $match): self
    {
        if (!$this->homeMatches->contains($match)) {
            $this->homeMatches[] = $match;
            $match->setHomeTeam($this);
        }

        return $this;
    }

    public function removeHomeMatch(Match $match): self
    {
        if ($this->homeMatches->removeElement($match)) {
            if ($match->getHomeTeam() === $this) {
                $match->setHomeTeam(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Match[]
     */
    public function getAwayMatches(): Collection
    {
        return $this->awayMatches;
    }

    public function addAwayMatch(Match $match): self
    {
        if (!$this->awayMatches->contains($match)) {
            $this->awayMatches[] = $match;
            $match->setAwayTeam($this);
        }

        return $this;
    }

    public function removeAwayMatch(Match $match): self
    {
        if ($this->awayMatches->removeElement($match)) {
            if ($match->getAwayTeam() === $this) {
                $match->setAwayTeam(null);
            }
        }

        return $this;
    }
}