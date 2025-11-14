<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cet email')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    private ?string $prenom = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $telephone = null;

    #[ORM\Column]
    private bool $isVerified = false;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_naissance = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $adresse = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ville = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $code_postal = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pays = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $numero_permis = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_expiration_permis = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pays_permis = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo_profil = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_inscription = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $statut = null;

    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'user', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $reservations;

    #[ORM\OneToMany(targetEntity: AVIS::class, mappedBy: 'user', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $aVIS;

    #[ORM\OneToMany(targetEntity: Incident::class, mappedBy: 'User', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $incidents;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $resetToken = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $resetTokenExpiresAt = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Favoris::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $favoris;

    // AJOUTEZ CES CHAMPS POUR LES DOCUMENTS
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $piece_identite = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $permis_conduire = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $googleId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatar = null;

    #[ORM\Column(length: 6, nullable: true)]
    private ?string $verificationCode = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $verificationCodeExpiresAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $verificationCodeSentAt = null;

    #[ORM\OneToMany(targetEntity: Disponibilite::class, mappedBy: 'user', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $disponibilites;

    #[ORM\OneToMany(targetEntity: Carburant::class, mappedBy: 'user', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $carburants;
#[ORM\OneToOne(mappedBy: 'user', targetEntity: Agence::class, cascade: ['persist', 'remove'])]
    private ?Agence $agence = null;

    public function getAgence(): ?Agence
    {
        return $this->agence;
    }

    public function setAgence(?Agence $agence): static
    {
        // si on remplace l’agence existante, détacher l’ancien lien
        if ($agence === null && $this->agence !== null) {
            $this->agence->setUser(null);
        }

        // si on attache une nouvelle agence, s’assurer que le côté propriétaire est synchro
        if ($agence !== null && $agence->getUser() !== $this) {
            $agence->setUser($this);
        }

        $this->agence = $agence;
        return $this;
    }
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->roles = ['ROLE_USER'];
        $this->reservations = new ArrayCollection();
        $this->aVIS = new ArrayCollection();
        $this->incidents = new ArrayCollection();
        $this->favoris = new ArrayCollection();
        $this->disponibilites = new ArrayCollection();
        $this->carburants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;
    }

    /**
     * A visual identifier that represents this user.
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }


    
  




    // ... Getters et Setters

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function setGoogleId(?string $googleId): self
    {
        $this->googleId = $googleId;
        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): self
    {
        $this->avatar = $avatar;
        return $this;
    }
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;
        return $this;
    }




/**
 * @return Collection<int, Favoris>
 */
public function getFavoris(): Collection
{
    return $this->favoris;
}

public function addFavori(Favoris $favori): static
{
    if (!$this->favoris->contains($favori)) {
        $this->favoris->add($favori);
        $favori->setUser($this);
    }

    return $this;
}

public function removeFavori(Favoris $favori): static
{
    if ($this->favoris->removeElement($favori)) {
        // set the owning side to null (unless already changed)
        if ($favori->getUser() === $this) {
            $favori->setUser(null);
        }
    }

    return $this;
}
    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;
        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;
        return $this;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }
public function getResetToken(): ?string
{
    return $this->resetToken;
}

public function setResetToken(?string $resetToken): static
{
    $this->resetToken = $resetToken;
    return $this;
}

public function getResetTokenExpiresAt(): ?\DateTimeInterface
{
    return $this->resetTokenExpiresAt;
}

public function setResetTokenExpiresAt(?\DateTimeInterface $resetTokenExpiresAt): static
{
    $this->resetTokenExpiresAt = $resetTokenExpiresAt;
    return $this;
}
 public function getVerificationCode(): ?string
                                  {
                                      return $this->verificationCode;
                                  }

    public function setVerificationCode(?string $verificationCode): static
    {
        $this->verificationCode = $verificationCode;
        return $this;
    }

    public function getVerificationCodeExpiresAt(): ?\DateTimeInterface
    {
        return $this->verificationCodeExpiresAt;
    }

    public function setVerificationCodeExpiresAt(?\DateTimeInterface $verificationCodeExpiresAt): static
    {
        $this->verificationCodeExpiresAt = $verificationCodeExpiresAt;
        return $this;
    }

    public function getVerificationCodeSentAt(): ?\DateTimeInterface
    {
        return $this->verificationCodeSentAt;
    }

    public function setVerificationCodeSentAt(?\DateTimeInterface $verificationCodeSentAt): static
    {
        $this->verificationCodeSentAt = $verificationCodeSentAt;
        return $this;
    }

    public function isVerificationCodeExpired(): bool
    {
        if (!$this->verificationCodeExpiresAt) {
            return true;
        }
        
        return new \DateTime() > $this->verificationCodeExpiresAt;
    }

    public function isValidVerificationCode(string $code): bool
    {
        return $this->verificationCode === $code && !$this->isVerificationCodeExpired();
    }
    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getNomComplet(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }

    public function getDateNaissance(): ?\DateTimeInterface
    {
        return $this->date_naissance;
    }

    public function setDateNaissance(?\DateTimeInterface $date_naissance): static
    {
        $this->date_naissance = $date_naissance;

        return $this;
    }
    
    public function getPieceIdentite(): ?string
    {
        return $this->piece_identite;
    }

    public function setPieceIdentite(?string $piece_identite): static
    {
        $this->piece_identite = $piece_identite;
        return $this;
    }

    public function getPermisConduire(): ?string
    {
        return $this->permis_conduire;
    }

    public function setPermisConduire(?string $permis_conduire): static
    {
        $this->permis_conduire = $permis_conduire;
        return $this;
    }


    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = $adresse;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getCodePostal(): ?string
    {
        return $this->code_postal;
    }

    public function setCodePostal(?string $code_postal): static
    {
        $this->code_postal = $code_postal;

        return $this;
    }

    public function getPays(): ?string
    {
        return $this->pays;
    }

    public function setPays(?string $pays): static
    {
        $this->pays = $pays;

        return $this;
    }

    public function getNumeroPermis(): ?string
    {
        return $this->numero_permis;
    }

    public function setNumeroPermis(?string $numero_permis): static
    {
        $this->numero_permis = $numero_permis;

        return $this;
    }

    public function getDateExpirationPermis(): ?\DateTimeInterface
    {
        return $this->date_expiration_permis;
    }

    public function setDateExpirationPermis(?\DateTimeInterface $date_expiration_permis): static
    {
        $this->date_expiration_permis = $date_expiration_permis;

        return $this;
    }

    public function getPaysPermis(): ?string
    {
        return $this->pays_permis;
    }

    public function setPaysPermis(?string $pays_permis): static
    {
        $this->pays_permis = $pays_permis;

        return $this;
    }

    public function getPhotoProfil(): ?string
    {
        return $this->photo_profil;
    }

    public function setPhotoProfil(?string $photo_profil): static
    {
        $this->photo_profil = $photo_profil;

        return $this;
    }

    public function getDateInscription(): ?\DateTimeInterface
    {
        return $this->date_inscription;
    }

    public function setDateInscription(?\DateTimeInterface $date_inscription): static
    {
        $this->date_inscription = $date_inscription;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setUser($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getUser() === $this) {
                $reservation->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, AVIS>
     */
    public function getAVIS(): Collection
    {
        return $this->aVIS;
    }

    public function addAVI(AVIS $aVI): static
    {
        if (!$this->aVIS->contains($aVI)) {
            $this->aVIS->add($aVI);
            $aVI->setUser($this);
        }

        return $this;
    }

    public function removeAVI(AVIS $aVI): static
    {
        if ($this->aVIS->removeElement($aVI)) {
            // set the owning side to null (unless already changed)
            if ($aVI->getUser() === $this) {
                $aVI->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Incident>
     */
    public function getIncidents(): Collection
    {
        return $this->incidents;
    }

    public function addIncident(Incident $incident): static
    {
        if (!$this->incidents->contains($incident)) {
            $this->incidents->add($incident);
            $incident->setUser($this);
        }

        return $this;
    }

    public function removeIncident(Incident $incident): static
    {
        if ($this->incidents->removeElement($incident)) {
            // set the owning side to null (unless already changed)
            if ($incident->getUser() === $this) {
                $incident->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Disponibilite>
     */
    public function getDisponibilites(): Collection
    {
        return $this->disponibilites;
    }

    public function addDisponibilite(Disponibilite $disponibilite): static
    {
        if (!$this->disponibilites->contains($disponibilite)) {
            $this->disponibilites->add($disponibilite);
            $disponibilite->setUser($this);
        }

        return $this;
    }

    public function removeDisponibilite(Disponibilite $disponibilite): static
    {
        if ($this->disponibilites->removeElement($disponibilite)) {
            // set the owning side to null (unless already changed)
            if ($disponibilite->getUser() === $this) {
                $disponibilite->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Carburant>
     */
    public function getCarburants(): Collection
    {
        return $this->carburants;
    }

    public function addCarburant(Carburant $carburant): static
    {
        if (!$this->carburants->contains($carburant)) {
            $this->carburants->add($carburant);
            $carburant->setUser($this);
        }

        return $this;
    }

    public function removeCarburant(Carburant $carburant): static
    {
        if ($this->carburants->removeElement($carburant)) {
            // set the owning side to null (unless already changed)
            if ($carburant->getUser() === $this) {
                $carburant->setUser(null);
            }
        }

        return $this;
    }
}