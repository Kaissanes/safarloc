<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $numero_reservation = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_debut = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $heure_debut = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_fin = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $heure_fin = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_reservation = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_paiement = null;
    
    #[ORM\OneToMany(targetEntity: Carburant::class, mappedBy: 'reservation')]
private Collection $carburants;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lieu_depart = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lieu_retour = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $statut = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $caution_versee = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: '0', nullable: true)]
    private ?string $prix_location = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prix_total = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prix_assurance = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prix_options = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: '0', nullable: true)]
    private ?string $kilometrage_prevu = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    private ?Vehicule $vehicule = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    private ?Agence $agence = null;

    #[ORM\OneToMany(targetEntity: Paiement::class, mappedBy: 'reservation')]
    private Collection $paiements;

    #[ORM\OneToMany(targetEntity: ETATLIEUX::class, mappedBy: 'reservation')]
    private Collection $eTATLIEUXes;

    #[ORM\ManyToMany(targetEntity: RESERVATIONOPTION::class, mappedBy: 'reservation')]
    private Collection $rESERVATIONOPTIONs;

    #[ORM\OneToMany(targetEntity: Incident::class, mappedBy: 'reservation')]
    private Collection $incidents;

    public function __construct()
    {
        $this->paiements = new ArrayCollection();
        $this->eTATLIEUXes = new ArrayCollection();
        $this->rESERVATIONOPTIONs = new ArrayCollection();
        $this->incidents = new ArrayCollection();
        $this->carburants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroReservation(): ?string
    {
        return $this->numero_reservation;
    }

    public function setNumeroReservation(?string $numero_reservation): static
    {
        $this->numero_reservation = $numero_reservation;

        return $this;
    }

    public function getDateDebut(): ?\DateTimeInterface
    {
        return $this->date_debut;
    }

    public function setDateDebut(?\DateTimeInterface $date_debut): static
    {
        $this->date_debut = $date_debut;

        return $this;
    }

    public function getHeureDebut(): ?\DateTimeInterface
    {
        return $this->heure_debut;
    }

    public function setHeureDebut(?\DateTimeInterface $heure_debut): static
    {
        $this->heure_debut = $heure_debut;

        return $this;
    }

    public function getDateFin(): ?\DateTimeInterface
    {
        return $this->date_fin;
    }

    public function setDateFin(?\DateTimeInterface $date_fin): static
    {
        $this->date_fin = $date_fin;

        return $this;
    }

    public function getHeureFin(): ?\DateTimeInterface
    {
        return $this->heure_fin;
    }

    public function setHeureFin(?\DateTimeInterface $heure_fin): static
    {
        $this->heure_fin = $heure_fin;

        return $this;
    }

    public function getDateReservation(): ?\DateTimeInterface
    {
        return $this->date_reservation;
    }

    public function setDateReservation(?\DateTimeInterface $date_reservation): static
    {
        $this->date_reservation = $date_reservation;

        return $this;
    }

    public function getDatePaiement(): ?\DateTimeInterface
    {
        return $this->date_paiement;
    }

    public function setDatePaiement(?\DateTimeInterface $date_paiement): static
    {
        $this->date_paiement = $date_paiement;

        return $this;
    }

    public function getLieuDepart(): ?string
    {
        return $this->lieu_depart;
    }

    public function setLieuDepart(?string $lieu_depart): static
    {
        $this->lieu_depart = $lieu_depart;

        return $this;
    }
    


    public function getLieuRetour(): ?string
    {
        return $this->lieu_retour;
    }

    public function setLieuRetour(?string $lieu_retour): static
    {
        $this->lieu_retour = $lieu_retour;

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

    public function getCautionVersee(): ?string
    {
        return $this->caution_versee;
    }

    public function setCautionVersee(?string $caution_versee): static
    {
        $this->caution_versee = $caution_versee;

        return $this;
    }

    public function getPrixLocation(): ?string
    {
        return $this->prix_location;
    }

    public function setPrixLocation(?string $prix_location): static
    {
        $this->prix_location = $prix_location;

        return $this;
    }

    public function getPrixTotal(): ?string
    {
        return $this->prix_total;
    }

    public function setPrixTotal(?string $prix_total): static
    {
        $this->prix_total = $prix_total;

        return $this;
    }

    public function getPrixAssurance(): ?string
    {
        return $this->prix_assurance;
    }

    public function setPrixAssurance(?string $prix_assurance): static
    {
        $this->prix_assurance = $prix_assurance;

        return $this;
    }

    public function getPrixOptions(): ?string
    {
        return $this->prix_options;
    }

    public function setPrixOptions(?string $prix_options): static
    {
        $this->prix_options = $prix_options;

        return $this;
    }

    public function getKilometragePrevu(): ?string
    {
        return $this->kilometrage_prevu;
    }

    public function setKilometragePrevu(?string $kilometrage_prevu): static
    {
        $this->kilometrage_prevu = $kilometrage_prevu;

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

    public function getVehicule(): ?Vehicule
    {
        return $this->vehicule;
    }

    public function setVehicule(?Vehicule $vehicule): static
    {
        $this->vehicule = $vehicule;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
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
     * @return Collection<int, Paiement>
     */
    public function getPaiements(): Collection
    {
        return $this->paiements;
    }

    public function addPaiement(Paiement $paiement): static
    {
        if (!$this->paiements->contains($paiement)) {
            $this->paiements->add($paiement);
            $paiement->setReservation($this);
        }

        return $this;
    }

    public function removePaiement(Paiement $paiement): static
    {
        if ($this->paiements->removeElement($paiement)) {
            // set the owning side to null (unless already changed)
            if ($paiement->getReservation() === $this) {
                $paiement->setReservation(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ETATLIEUX>
     */
    public function getETATLIEUXes(): Collection
    {
        return $this->eTATLIEUXes;
    }

    public function addETATLIEUX(ETATLIEUX $eTATLIEUX): static
    {
        if (!$this->eTATLIEUXes->contains($eTATLIEUX)) {
            $this->eTATLIEUXes->add($eTATLIEUX);
            $eTATLIEUX->setReservation($this);
        }

        return $this;
    }

    public function removeETATLIEUX(ETATLIEUX $eTATLIEUX): static
    {
        if ($this->eTATLIEUXes->removeElement($eTATLIEUX)) {
            // set the owning side to null (unless already changed)
            if ($eTATLIEUX->getReservation() === $this) {
                $eTATLIEUX->setReservation(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RESERVATIONOPTION>
     */
    public function getRESERVATIONOPTIONs(): Collection
    {
        return $this->rESERVATIONOPTIONs;
    }

    public function addRESERVATIONOPTION(RESERVATIONOPTION $rESERVATIONOPTION): static
    {
        if (!$this->rESERVATIONOPTIONs->contains($rESERVATIONOPTION)) {
            $this->rESERVATIONOPTIONs->add($rESERVATIONOPTION);
            $rESERVATIONOPTION->addReservation($this);
        }

        return $this;
    }

    public function removeRESERVATIONOPTION(RESERVATIONOPTION $rESERVATIONOPTION): static
    {
        if ($this->rESERVATIONOPTIONs->removeElement($rESERVATIONOPTION)) {
            $rESERVATIONOPTION->removeReservation($this);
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
            $incident->setReservation($this);
        }

        return $this;
    }

    public function removeIncident(Incident $incident): static
    {
        if ($this->incidents->removeElement($incident)) {
            // set the owning side to null (unless already changed)
            if ($incident->getReservation() === $this) {
                $incident->setReservation(null);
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
        $carburant->setReservation($this);
    }

    return $this;
}

public function removeCarburant(Carburant $carburant): static
{
    if ($this->carburants->removeElement($carburant)) {
        // set the owning side to null (unless already changed)
        if ($carburant->getReservation() === $this) {
            $carburant->setReservation(null);
        }
    }

    return $this;
}
}