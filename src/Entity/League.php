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
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"name": "ipartial", "country": "ipartial"})
 * @ApiFilter(BooleanFilter::class, properties={"isActive"})
 * @ApiFilter(OrderFilter::class, properties={"name", "country"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass=App\Repository\LeagueRepository::class)
 * @Vich\Uploadable
 */
class League
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=36)
     * @ORM\GeneratedValue(strategy="NONE")
     * @Groups({"leagueRead", "leagueWrite", "leagueBasic"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     * @Assert\NotBlank()
     * @Groups({"leagueRead", "leagueWrite", "leagueBasic"})
     */
    private $name;

    /**
     * @ORM\Column(type="string", length=255)
     * @Groups({"leagueRead", "leagueWrite", "leagueBasic"})
     */
    private $country;

    /**
     * @ORM\Column(type="boolean")
     * @Groups({"leagueRead", "leagueWrite", "leagueBasic"})
     */
    private $isActive = true;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"leagueRead", "leagueBasic"})
     */
    private $dateCreated;

    /**
     * @var string|null An image of the item. This can be a \[\[URL\]\] or a fully described \[\[ImageObject\]\].
     *
     * @ApiProperty(iri="http://schema.org/image")
     * @ORM\Column(name="image", type="string", length=255, nullable=true)
     * @Groups({"leagueRead", "leagueWrite", "leagueUpdate"})
     */
    protected $image;

    /**
     * @var string
     * @Groups({"leagueRead", "leagueWrite", "leagueBasic"})
     */
    private $imageUrl;

    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"imageAttach"})
     * @Vich\UploadableField(mapping="leagues_media", fileNameProperty="image")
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
     * @ORM\OneToMany(targetEntity=Team::class, mappedBy="league")
     * @Groups({"leagueRead"})
     */
    private $teams;

    public function __construct()
    {
        $this->id = Uuid::uuid4()->toString();
        $this->dateCreated = new \DateTime();
        $this->teams = new ArrayCollection();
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

    /**
     * @return Collection<int, Team>
     */
    public function getTeams(): Collection
    {
        return $this->teams;
    }

    public function addTeam(Team $team): self
    {
        if (!$this->teams->contains($team)) {
            $this->teams[] = $team;
            $team->setLeague($this);
        }
        return $this;
    }

    public function removeTeam(Team $team): self
    {
        if ($this->teams->removeElement($team)) {
            if ($team->getLeague() === $this) {
                $team->setLeague(null);
            }
        }
        return $this;
    }
}