<?php

namespace App\Entity;

use App\Repository\ETATLIEUXRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ETATLIEUXRepository::class)]
class ETATLIEUX
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $type = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_etat = null;

    #[ORM\Column(nullable: true)]
    private ?float $kilometrage = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $niveau_carburant = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $etat_carrosserie = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $etat_interieur = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $etat_pneumatiques = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(nullable: true)]
    private ?array $photos = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $signature_client = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $signature_agent = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $niveau_eau = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $niveau_huile = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $status = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $etat_siege = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $niveau_liquide_refroidissemen = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $niveau_liquide_frein = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $niveau_lave_pare_brise = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $niveau_liquide_direction_assistee = null;

    #[ORM\ManyToOne(inversedBy: 'eTATLIEUXes')]
    private ?Reservation $reservation = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getDateEtat(): ?\DateTimeInterface
    {
        return $this->date_etat;
    }

    public function setDateEtat(?\DateTimeInterface $date_etat): static
    {
        $this->date_etat = $date_etat;

        return $this;
    }

    public function getKilometrage(): ?float
    {
        return $this->kilometrage;
    }

    public function setKilometrage(?float $kilometrage): static
    {
        $this->kilometrage = $kilometrage;

        return $this;
    }

    public function getNiveauCarburant(): ?string
    {
        return $this->niveau_carburant;
    }

    public function setNiveauCarburant(?string $niveau_carburant): static
    {
        $this->niveau_carburant = $niveau_carburant;

        return $this;
    }

    public function getEtatCarrosserie(): ?string
    {
        return $this->etat_carrosserie;
    }

    public function setEtatCarrosserie(?string $etat_carrosserie): static
    {
        $this->etat_carrosserie = $etat_carrosserie;

        return $this;
    }

    public function getEtatInterieur(): ?string
    {
        return $this->etat_interieur;
    }

    public function setEtatInterieur(?string $etat_interieur): static
    {
        $this->etat_interieur = $etat_interieur;

        return $this;
    }

    public function getEtatPneumatiques(): ?string
    {
        return $this->etat_pneumatiques;
    }

    public function setEtatPneumatiques(?string $etat_pneumatiques): static
    {
        $this->etat_pneumatiques = $etat_pneumatiques;

        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): static
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    public function getPhotos(): ?array
    {
        return $this->photos;
    }

    public function setPhotos(?array $photos): static
    {
        $this->photos = $photos;

        return $this;
    }

    public function getSignatureClient(): ?string
    {
        return $this->signature_client;
    }

    public function setSignatureClient(?string $signature_client): static
    {
        $this->signature_client = $signature_client;

        return $this;
    }

    public function getSignatureAgent(): ?string
    {
        return $this->signature_agent;
    }

    public function setSignatureAgent(?string $signature_agent): static
    {
        $this->signature_agent = $signature_agent;

        return $this;
    }

    public function getNiveauEau(): ?string
    {
        return $this->niveau_eau;
    }

    public function setNiveauEau(?string $niveau_eau): static
    {
        $this->niveau_eau = $niveau_eau;

        return $this;
    }

    public function getNiveauHuile(): ?string
    {
        return $this->niveau_huile;
    }

    public function setNiveauHuile(?string $niveau_huile): static
    {
        $this->niveau_huile = $niveau_huile;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getEtatSiege(): ?string
    {
        return $this->etat_siege;
    }

    public function setEtatSiege(?string $etat_siege): static
    {
        $this->etat_siege = $etat_siege;

        return $this;
    }

    public function getNiveauLiquideRefroidissemen(): ?string
    {
        return $this->niveau_liquide_refroidissemen;
    }

    public function setNiveauLiquideRefroidissemen(?string $niveau_liquide_refroidissemen): static
    {
        $this->niveau_liquide_refroidissemen = $niveau_liquide_refroidissemen;

        return $this;
    }

    public function getNiveauLiquideFrein(): ?string
    {
        return $this->niveau_liquide_frein;
    }

    public function setNiveauLiquideFrein(?string $niveau_liquide_frein): static
    {
        $this->niveau_liquide_frein = $niveau_liquide_frein;

        return $this;
    }

    public function getNiveauLavePareBrise(): ?string
    {
        return $this->niveau_lave_pare_brise;
    }

    public function setNiveauLavePareBrise(?string $niveau_lave_pare_brise): static
    {
        $this->niveau_lave_pare_brise = $niveau_lave_pare_brise;

        return $this;
    }

    public function getNiveauLiquideDirectionAssistee(): ?string
    {
        return $this->niveau_liquide_direction_assistee;
    }

    public function setNiveauLiquideDirectionAssistee(?string $niveau_liquide_direction_assistee): static
    {
        $this->niveau_liquide_direction_assistee = $niveau_liquide_direction_assistee;

        return $this;
    }

    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): static
    {
        $this->reservation = $reservation;

        return $this;
    }
}
