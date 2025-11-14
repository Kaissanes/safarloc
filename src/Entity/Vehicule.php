<?php

namespace App\Entity;

use App\Repository\VehiculeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VehiculeRepository::class)]
class Vehicule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $immatriculation = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $marque = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $modele = null;

    #[ORM\Column(length: 255)]
    private ?string $annee = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: '0', nullable: true)]
    private ?string $kilometrage = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $numero_chassis = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $type_carburant = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $transmission = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nb_portes = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nb_places = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cylindree = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $consommation = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prix_jour = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prix_semaine = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prix_mois = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $caution = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $statut = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_mise_circulation = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $puissance_fiscale = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\OneToMany(targetEntity: Photo::class, mappedBy: 'vehicule', orphanRemoval: true, cascade: ['persist', 'remove'])]
    private Collection $photos;

    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'vehicule', cascade: ['remove'])]
    private Collection $reservations;

    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'vehicule', cascade: ['remove'])]
    private Collection $documents;

    #[ORM\OneToMany(mappedBy: 'vehicule', targetEntity: Favoris::class, orphanRemoval: true, cascade: ['remove'])]
    private Collection $favoris;

    #[ORM\ManyToMany(targetEntity: Equipement::class, mappedBy: 'vehicules')]
    private Collection $equipements;

    #[ORM\OneToMany(targetEntity: Maintenance::class, mappedBy: 'vehicule', cascade: ['remove'])]
    private Collection $maintenances;

    #[ORM\OneToMany(targetEntity: Incident::class, mappedBy: 'vehicule', cascade: ['remove'])]
    private Collection $incidents;

    #[ORM\ManyToOne(inversedBy: 'vehicules')]
    private ?Category $category = null;

    #[ORM\OneToMany(targetEntity: Assurance::class, mappedBy: 'vehicule', cascade: ['remove'])]
    private Collection $assurances;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $Condtion_generales = null;
    
    #[ORM\ManyToOne(targetEntity: Agence::class, inversedBy: 'vehicules')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Agence $agence = null;

    #[ORM\OneToMany(targetEntity: Disponibilite::class, mappedBy: 'vehicule', cascade: ['remove'])]
    private Collection $disponibilites;

    public function __construct()
    {
        $this->photos = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->documents = new ArrayCollection();
        $this->equipements = new ArrayCollection();
        $this->maintenances = new ArrayCollection();
        $this->incidents = new ArrayCollection();
        $this->assurances = new ArrayCollection();
        $this->favoris = new ArrayCollection();
        $this->disponibilites = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getImmatriculation(): ?string
    {
        return $this->immatriculation;
    }

    public function setImmatriculation(string $immatriculation): static
    {
        $this->immatriculation = $immatriculation;

        return $this;
    }

    public function getMarque(): ?string
    {
        return $this->marque;
    }

    public function setMarque(?string $marque): static
    {
        $this->marque = $marque;

        return $this;
    }

    public function getModele(): ?string
    {
        return $this->modele;
    }

    public function setModele(?string $modele): static
    {
        $this->modele = $modele;

        return $this;
    }

    public function getAnnee(): ?string
    {
        return $this->annee;
    }

    public function setAnnee(string $annee): static
    {
        $this->annee = $annee;

        return $this;
    }

    public function getKilometrage(): ?string
    {
        return $this->kilometrage;
    }

    public function setKilometrage(?string $kilometrage): static
    {
        $this->kilometrage = $kilometrage;

        return $this;
    }

    public function getNumeroChassis(): ?string
    {
        return $this->numero_chassis;
    }

    public function setNumeroChassis(?string $numero_chassis): static
    {
        $this->numero_chassis = $numero_chassis;

        return $this;
    }

    public function getTypeCarburant(): ?string
    {
        return $this->type_carburant;
    }

    public function setTypeCarburant(?string $type_carburant): static
    {
        $this->type_carburant = $type_carburant;

        return $this;
    }

    public function getTransmission(): ?string
    {
        return $this->transmission;
    }

    public function setTransmission(?string $transmission): static
    {
        $this->transmission = $transmission;

        return $this;
    }

    public function getNbPortes(): ?string
    {
        return $this->nb_portes;
    }

    public function setNbPortes(?string $nb_portes): static
    {
        $this->nb_portes = $nb_portes;

        return $this;
    }

    public function getNbPlaces(): ?string
    {
        return $this->nb_places;
    }

    public function setNbPlaces(?string $nb_places): static
    {
        $this->nb_places = $nb_places;

        return $this;
    }

    public function getCylindree(): ?string
    {
        return $this->cylindree;
    }

    public function setCylindree(?string $cylindree): static
    {
        $this->cylindree = $cylindree;

        return $this;
    }

    public function getConsommation(): ?string
    {
        return $this->consommation;
    }

    public function setConsommation(?string $consommation): static
    {
        $this->consommation = $consommation;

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

    public function getPrixSemaine(): ?string
    {
        return $this->prix_semaine;
    }

    public function setPrixSemaine(?string $prix_semaine): static
    {
        $this->prix_semaine = $prix_semaine;

        return $this;
    }

    public function getPrixMois(): ?string
    {
        return $this->prix_mois;
    }

    public function setPrixMois(?string $prix_mois): static
    {
        $this->prix_mois = $prix_mois;

        return $this;
    }

    public function getCaution(): ?string
    {
        return $this->caution;
    }

    public function setCaution(?string $caution): static
    {
        $this->caution = $caution;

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

    public function getDateMiseCirculation(): ?\DateTimeInterface
    {
        return $this->date_mise_circulation;
    }

    public function setDateMiseCirculation(?\DateTimeInterface $date_mise_circulation): static
    {
        $this->date_mise_circulation = $date_mise_circulation;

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

    public function getPuissanceFiscale(): ?string
    {
        return $this->puissance_fiscale;
    }

    public function setPuissanceFiscale(?string $puissance_fiscale): static
    {
        $this->puissance_fiscale = $puissance_fiscale;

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

    /**
     * @return Collection<int, Photo>
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    public function addPhoto(Photo $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
            $photo->setVehicule($this);
        }

        return $this;
    }

    public function removePhoto(Photo $photo): static
    {
        if ($this->photos->removeElement($photo)) {
            // set the owning side to null (unless already changed)
            if ($photo->getVehicule() === $this) {
                $photo->setVehicule(null);
            }
        }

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
            $reservation->setVehicule($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getVehicule() === $this) {
                $reservation->setVehicule(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Document>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    public function addDocument(Document $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setVehicule($this);
        }

        return $this;
    }

    public function removeDocument(Document $document): static
    {
        if ($this->documents->removeElement($document)) {
            // set the owning side to null (unless already changed)
            if ($document->getVehicule() === $this) {
                $document->setVehicule(null);
            }
        }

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
            $favori->setVehicule($this);
        }

        return $this;
    }

    public function removeFavori(Favoris $favori): static
    {
        if ($this->favoris->removeElement($favori)) {
            // set the owning side to null (unless already changed)
            if ($favori->getVehicule() === $this) {
                $favori->setVehicule(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Equipement>
     */
    public function getEquipements(): Collection
    {
        return $this->equipements;
    }

    public function addEquipement(Equipement $equipement): static
    {
        if (!$this->equipements->contains($equipement)) {
            $this->equipements->add($equipement);
            $equipement->addVehicule($this);
        }

        return $this;
    }

    public function removeEquipement(Equipement $equipement): static
    {
        if ($this->equipements->removeElement($equipement)) {
            $equipement->removeVehicule($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Maintenance>
     */
    public function getMaintenances(): Collection
    {
        return $this->maintenances;
    }

    public function addMaintenance(Maintenance $maintenance): static
    {
        if (!$this->maintenances->contains($maintenance)) {
            $this->maintenances->add($maintenance);
            $maintenance->setVehicule($this);
        }

        return $this;
    }

    public function removeMaintenance(Maintenance $maintenance): static
    {
        if ($this->maintenances->removeElement($maintenance)) {
            // set the owning side to null (unless already changed)
            if ($maintenance->getVehicule() === $this) {
                $maintenance->setVehicule(null);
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
            $incident->setVehicule($this);
        }

        return $this;
    }

    public function removeIncident(Incident $incident): static
    {
        if ($this->incidents->removeElement($incident)) {
            // set the owning side to null (unless already changed)
            if ($incident->getVehicule() === $this) {
                $incident->setVehicule(null);
            }
        }

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    /**
     * @return Collection<int, Assurance>
     */
    public function getAssurances(): Collection
    {
        return $this->assurances;
    }

    public function addAssurance(Assurance $assurance): static
    {
        if (!$this->assurances->contains($assurance)) {
            $this->assurances->add($assurance);
            $assurance->setVehicule($this);
        }

        return $this;
    }

    public function removeAssurance(Assurance $assurance): static
    {
        if ($this->assurances->removeElement($assurance)) {
            // set the owning side to null (unless already changed)
            if ($assurance->getVehicule() === $this) {
                $assurance->setVehicule(null);
            }
        }

        return $this;
    }

    public function getCondtionGenerales(): ?string
    {
        return $this->Condtion_generales;
    }

    public function setCondtionGenerales(?string $Condtion_generales): static
    {
        $this->Condtion_generales = $Condtion_generales;

        return $this;
    }

    public function __toString(): string
    {
        return $this->marque . ' ' . $this->modele . ' (' . $this->immatriculation . ')';
    }

    public function getAgence(): ?Agence
    {
        return $this->agence;
    }

    public function setAgence(?Agence $agence): static
    {
        $this->agence = $agence;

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
            $disponibilite->setVehicule($this);
        }

        return $this;
    }

    public function removeDisponibilite(Disponibilite $disponibilite): static
    {
        if ($this->disponibilites->removeElement($disponibilite)) {
            // set the owning side to null (unless already changed)
            if ($disponibilite->getVehicule() === $this) {
                $disponibilite->setVehicule(null);
            }
        }

        return $this;
    }
}