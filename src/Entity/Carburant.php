<?php

namespace App\Entity;

use App\Repository\CarburantRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CarburantRepository::class)]
#[ORM\Table(name: 'carburant')]
#[ORM\HasLifecycleCallbacks]
class Carburant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Reservation::class)]
    #[ORM\JoinColumn(name: 'reservation_id', nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'La réservation est obligatoire')]
    private ?Reservation $reservation = null;

    #[ORM\Column(type: 'datetime', name: 'date')]
    #[Assert\NotNull(message: 'La date est obligatoire')]
    #[Assert\Type(\DateTimeInterface::class)]
    #[Assert\LessThanOrEqual(
        value: 'now',
        message: 'La date ne peut pas être dans le futur'
    )]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(type: 'string', length: 20)]
    #[Assert\NotBlank(message: 'Le type est obligatoire')]
    #[Assert\Choice(
        choices: ['declaration', 'plein', 'appoint', 'controle'],
        message: 'Type invalide. Valeurs acceptées : declaration, plein, appoint, controle'
    )]
    #[Assert\Length(
        max: 20,
        maxMessage: 'Le type ne peut pas dépasser {{ limit }} caractères'
    )]
    private ?string $type = 'declaration';

    #[ORM\Column(type: 'float', name: 'niveau_carburant', nullable: true)]
    #[Assert\Type(
        type: 'float',
        message: 'Le niveau de carburant doit être un nombre décimal'
    )]
    #[Assert\Range(
        min: 0,
        max: 100,
        notInRangeMessage: 'Le niveau de carburant doit être entre {{ min }}% et {{ max }}%'
    )]
    private ?float $niveauCarburant = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Assert\Type(
        type: 'float',
        message: 'La quantité doit être un nombre décimal'
    )]
    #[Assert\Positive(message: 'La quantité doit être positive')]
    #[Assert\Range(
        min: 0.01,
        max: 500,
        notInRangeMessage: 'La quantité doit être entre {{ min }} et {{ max }} litres'
    )]
    private ?float $quantite = null;

    #[ORM\Column(type: 'float', name: 'cout_total', nullable: true)]
    #[Assert\Type(
        type: 'float',
        message: 'Le coût total doit être un nombre décimal'
    )]
    #[Assert\PositiveOrZero(message: 'Le coût total doit être positif ou nul')]
    #[Assert\Range(
        min: 0,
        max: 10000,
        notInRangeMessage: 'Le coût total doit être entre {{ min }}€ et {{ max }}€'
    )]
    private ?float $coutTotal = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\Type(
        type: 'integer',
        message: 'Le kilométrage doit être un nombre entier'
    )]
    #[Assert\PositiveOrZero(message: 'Le kilométrage doit être positif ou nul')]
    #[Assert\Range(
        min: 0,
        max: 9999999,
        notInRangeMessage: 'Le kilométrage doit être entre {{ min }} et {{ max }} km'
    )]
    private ?int $kilometrage = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(
        max: 5000,
        maxMessage: 'Le commentaire ne peut pas dépasser {{ limit }} caractères'
    )]
    private ?string $commentaire = null;

    #[ORM\Column(type: 'datetime', name: 'created_at')]
    #[Assert\NotNull]
    #[Assert\Type(\DateTimeInterface::class)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: 'datetime', name: 'updated_at')]
    #[Assert\NotNull]
    #[Assert\Type(\DateTimeInterface::class)]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->date = new \DateTime();
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    /**
     * Callback exécuté avant la persistance
     */
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        if ($this->createdAt === null) {
            $this->createdAt = new \DateTime();
        }
        
        if ($this->updatedAt === null) {
            $this->updatedAt = new \DateTime();
        }

        // Sanitize commentaire
        if ($this->commentaire !== null) {
            $this->commentaire = $this->sanitizeText($this->commentaire);
        }

        // Validation cohérence des données
        $this->validateBusinessRules();
    }

    /**
     * Callback exécuté avant la mise à jour
     */
    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTime();

        // Sanitize commentaire
        if ($this->commentaire !== null) {
            $this->commentaire = $this->sanitizeText($this->commentaire);
        }

        // Validation cohérence des données
        $this->validateBusinessRules();
    }

    /**
     * Nettoie et sécurise le texte
     */
    private function sanitizeText(string $text): string
    {
        // Supprime les balises HTML/PHP
        $text = strip_tags($text);
        
        // Supprime les caractères de contrôle sauf \n, \r, \t
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        
        // Trim espaces
        $text = trim($text);
        
        return $text;
    }

    /**
     * Valide les règles métier
     */
    private function validateBusinessRules(): void
    {
        // Si quantité et coût total sont renseignés, vérifier la cohérence
        if ($this->quantite !== null && $this->coutTotal !== null) {
            if ($this->quantite > 0 && $this->coutTotal === 0.0) {
                throw new \LogicException('Le coût total ne peut pas être nul si une quantité est renseignée');
            }
        }

        // Niveau de carburant ne peut pas dépasser 100%
        if ($this->niveauCarburant !== null && $this->niveauCarburant > 100) {
            $this->niveauCarburant = 100.0;
        }

        // Arrondir les montants
        if ($this->quantite !== null) {
            $this->quantite = round($this->quantite, 2);
        }

        if ($this->coutTotal !== null) {
            $this->coutTotal = round($this->coutTotal, 2);
        }

        if ($this->niveauCarburant !== null) {
            $this->niveauCarburant = round($this->niveauCarburant, 1);
        }
    }

    // Getters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function getNiveauCarburant(): ?float
    {
        return $this->niveauCarburant;
    }

    public function getQuantite(): ?float
    {
        return $this->quantite;
    }

    public function getCoutTotal(): ?float
    {
        return $this->coutTotal;
    }

    public function getKilometrage(): ?int
    {
        return $this->kilometrage;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    // Setters avec validation

    public function setReservation(?Reservation $reservation): static
    {
        if ($reservation === null) {
            throw new \InvalidArgumentException('La réservation ne peut pas être nulle');
        }
        
        $this->reservation = $reservation;
        return $this;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        if ($date > new \DateTime()) {
            throw new \InvalidArgumentException('La date ne peut pas être dans le futur');
        }
        
        $this->date = $date;
        return $this;
    }

    public function setType(string $type): static
    {
        $validTypes = ['declaration', 'plein', 'appoint', 'controle'];
        
        if (!in_array($type, $validTypes, true)) {
            throw new \InvalidArgumentException(sprintf(
                'Type invalide "%s". Valeurs acceptées : %s',
                $type,
                implode(', ', $validTypes)
            ));
        }
        
        $this->type = $type;
        return $this;
    }

    public function setNiveauCarburant(?float $niveauCarburant): static
    {
        if ($niveauCarburant !== null) {
            if ($niveauCarburant < 0 || $niveauCarburant > 100) {
                throw new \InvalidArgumentException('Le niveau de carburant doit être entre 0 et 100%');
            }
            $niveauCarburant = round($niveauCarburant, 1);
        }
        
        $this->niveauCarburant = $niveauCarburant;
        return $this;
    }

    public function setQuantite(?float $quantite): static
    {
        if ($quantite !== null) {
            if ($quantite < 0) {
                throw new \InvalidArgumentException('La quantité ne peut pas être négative');
            }
            
            if ($quantite > 500) {
                throw new \InvalidArgumentException('La quantité ne peut pas dépasser 500 litres');
            }
            
            $quantite = round($quantite, 2);
        }
        
        $this->quantite = $quantite;
        return $this;
    }

    public function setCoutTotal(?float $coutTotal): static
    {
        if ($coutTotal !== null) {
            if ($coutTotal < 0) {
                throw new \InvalidArgumentException('Le coût total ne peut pas être négatif');
            }
            
            if ($coutTotal > 10000) {
                throw new \InvalidArgumentException('Le coût total ne peut pas dépasser 10 000€');
            }
            
            $coutTotal = round($coutTotal, 2);
        }
        
        $this->coutTotal = $coutTotal;
        return $this;
    }

    public function setKilometrage(?int $kilometrage): static
    {
        if ($kilometrage !== null) {
            if ($kilometrage < 0) {
                throw new \InvalidArgumentException('Le kilométrage ne peut pas être négatif');
            }
            
            if ($kilometrage > 9999999) {
                throw new \InvalidArgumentException('Le kilométrage ne peut pas dépasser 9 999 999 km');
            }
        }
        
        $this->kilometrage = $kilometrage;
        return $this;
    }

    public function setCommentaire(?string $commentaire): static
    {
        if ($commentaire !== null) {
            $commentaire = $this->sanitizeText($commentaire);
            
            if (strlen($commentaire) > 5000) {
                throw new \InvalidArgumentException('Le commentaire ne peut pas dépasser 5000 caractères');
            }
        }
        
        $this->commentaire = $commentaire;
        return $this;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    /**
     * Méthode utilitaire pour calculer le prix au litre
     */
    public function getPrixAuLitre(): ?float
    {
        if ($this->quantite !== null && $this->coutTotal !== null && $this->quantite > 0) {
            return round($this->coutTotal / $this->quantite, 3);
        }
        
        return null;
    }

    /**
     * Méthode pour vérifier si l'enregistrement est complet
     */
    public function isComplete(): bool
    {
        return $this->reservation !== null
            && $this->date !== null
            && $this->type !== null
            && $this->quantite !== null
            && $this->coutTotal !== null
            && $this->kilometrage !== null;
    }

    /**
     * Représentation string sécurisée
     */
    public function __toString(): string
    {
        return sprintf(
            'Carburant #%d - %s - %s',
            $this->id ?? 0,
            $this->type ?? 'N/A',
            $this->date ? $this->date->format('d/m/Y') : 'N/A'
        );
    }

    /**
     * Sérialisation sécurisée
     */
    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'reservation_id' => $this->reservation?->getId(),
            'date' => $this->date?->format('Y-m-d H:i:s'),
            'type' => $this->type,
            'niveauCarburant' => $this->niveauCarburant,
            'quantite' => $this->quantite,
            'coutTotal' => $this->coutTotal,
            'kilometrage' => $this->kilometrage,
            // Ne pas sérialiser le commentaire pour des raisons de sécurité
        ];
    }
}