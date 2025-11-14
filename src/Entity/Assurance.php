<?php

namespace App\Entity;

use App\Repository\AssuranceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AssuranceRepository::class)]
class Assurance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $type = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prix_jour = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $franchise = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $couverture_dommages = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $couverture_vol = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $assistance_24h = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $vehicule_remplacement = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $conducteur_supplementaire = null;

    #[ORM\ManyToOne(inversedBy: 'assurances')]
    private ?Vehicule $vehicule = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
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

    public function getPrixJour(): ?string
    {
        return $this->prix_jour;
    }

    public function setPrixJour(?string $prix_jour): static
    {
        $this->prix_jour = $prix_jour;

        return $this;
    }

    public function getFranchise(): ?string
    {
        return $this->franchise;
    }

    public function setFranchise(?string $franchise): static
    {
        $this->franchise = $franchise;

        return $this;
    }

    public function getCouvertureDommages(): ?string
    {
        return $this->couverture_dommages;
    }

    public function setCouvertureDommages(?string $couverture_dommages): static
    {
        $this->couverture_dommages = $couverture_dommages;

        return $this;
    }

    public function getCouvertureVol(): ?string
    {
        return $this->couverture_vol;
    }

    public function setCouvertureVol(?string $couverture_vol): static
    {
        $this->couverture_vol = $couverture_vol;

        return $this;
    }

    public function getAssistance24h(): ?string
    {
        return $this->assistance_24h;
    }

    public function setAssistance24h(?string $assistance_24h): static
    {
        $this->assistance_24h = $assistance_24h;

        return $this;
    }

    public function getVehiculeRemplacement(): ?string
    {
        return $this->vehicule_remplacement;
    }

    public function setVehiculeRemplacement(?string $vehicule_remplacement): static
    {
        $this->vehicule_remplacement = $vehicule_remplacement;

        return $this;
    }

    public function getConducteurSupplementaire(): ?string
    {
        return $this->conducteur_supplementaire;
    }

    public function setConducteurSupplementaire(?string $conducteur_supplementaire): static
    {
        $this->conducteur_supplementaire = $conducteur_supplementaire;

        return $this;
    }

    public function getVehicule(): ?Vehicule
    {
        return $this->vehicule;
    }

    public function setVehicule(?Vehicule $vehicule): static
    {
        $this->vehicule = $vehicule;

        return $this;
    }
}
