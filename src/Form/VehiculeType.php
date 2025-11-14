<?php
namespace App\Form;

use App\Entity\Vehicule;
use App\Entity\Equipement;
use App\Entity\Category;
use App\Entity\Agence;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

class VehiculeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('agence', EntityType::class, [
                'class' => Agence::class,
                'choice_label' => 'nom',
                'label' => 'Agence',
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sélectionnez une agence',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez sélectionner l\'agence du véhicule'])
                ]
            ])
            ->add('immatriculation', TextType::class, [
                'label' => 'Immatriculation',
                'attr' => [
                    'placeholder' => 'Ex: AB-123-CD',
                    'class' => 'form-control'
                ]
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => "nom",
                'label' => 'Catégorie concernée',
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sélectionnez une catégorie',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez sélectionner la catégorie de ce véhicule'])
                ]
            ])
            ->add('marque', TextType::class, [
                'label' => 'Marque',
                'attr' => [
                    'placeholder' => 'Ex: Peugeot',
                    'class' => 'form-control'
                ]
            ])
            ->add('modele', TextType::class, [
                'label' => 'Modèle',
                'attr' => [
                    'placeholder' => 'Ex: 308',
                    'class' => 'form-control'
                ]
            ])
            ->add('annee', IntegerType::class, [
                'label' => 'Année',
                'attr' => [
                    'placeholder' => 'Ex: 2023',
                    'min' => 1900,
                    'max' => date('Y') + 1,
                    'class' => 'form-control'
                ]
            ])
            ->add('kilometrage', IntegerType::class, [
                'label' => 'Kilométrage',
                'attr' => [
                    'placeholder' => 'Ex: 50000',
                    'min' => 0,
                    'class' => 'form-control'
                ]
            ])
            ->add('numero_chassis', TextType::class, [
                'label' => 'Numéro de châssis',
                'attr' => [
                    'placeholder' => 'Ex: VF1234567890ABCDE',
                    'class' => 'form-control'
                ]
            ])
            ->add('type_carburant', ChoiceType::class, [
                'label' => 'Type de carburant',
                'choices' => [
                    'Essence' => 'essence',
                    'Diesel' => 'diesel',
                    'Électrique' => 'electrique',
                    'Hybride' => 'hybride',
                    'GPL' => 'gpl',
                    'Hydrogène' => 'hydrogene'
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('transmission', ChoiceType::class, [
                'label' => 'Transmission',
                'choices' => [
                    'Manuelle' => 'manuelle',
                    'Automatique' => 'automatique',
                    'Semi-automatique' => 'semi-automatique'
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('nb_portes', IntegerType::class, [
                'label' => 'Nombre de portes',
                'attr' => [
                    'min' => 2,
                    'max' => 5,
                    'class' => 'form-control'
                ]
            ])
            ->add('nb_places', IntegerType::class, [
                'label' => 'Nombre de places',
                'attr' => [
                    'min' => 2,
                    'max' => 9,
                    'class' => 'form-control'
                ]
            ])
            ->add('cylindree', NumberType::class, [
                'label' => 'Cylindrée (cm³)',
                'attr' => [
                    'placeholder' => 'Ex: 1600',
                    'step' => '0.1',
                    'class' => 'form-control'
                ],
                'required' => false
            ])
            ->add('consommation', NumberType::class, [
                'label' => 'Consommation (L/100km)',
                'attr' => [
                    'placeholder' => 'Ex: 5.5',
                    'step' => '0.1',
                    'min' => 0,
                    'class' => 'form-control'
                ],
                'required' => false
            ])
            ->add('prix_jour', MoneyType::class, [
                'label' => 'Prix par jour',
                'currency' => 'EUR',
                'attr' => [
                    'placeholder' => 'Ex: 50',
                    'class' => 'form-control'
                ]
            ])
            ->add('prix_semaine', MoneyType::class, [
                'label' => 'Prix par semaine',
                'currency' => 'EUR',
                'attr' => [
                    'placeholder' => 'Ex: 300',
                    'class' => 'form-control'
                ]
            ])
            ->add('prix_mois', MoneyType::class, [
                'label' => 'Prix par mois',
                'currency' => 'EUR',
                'attr' => [
                    'placeholder' => 'Ex: 1000',
                    'class' => 'form-control'
                ]
            ])
            ->add('caution', MoneyType::class, [
                'label' => 'Caution',
                'currency' => 'EUR',
                'attr' => [
                    'placeholder' => 'Ex: 500',
                    'class' => 'form-control'
                ]
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Disponible' => 'disponible',
                    'Loué' => 'loue',
                    'En maintenance' => 'maintenance',
                    'Indisponible' => 'indisponible'
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('date_mise_circulation', DateType::class, [
                'label' => 'Date de mise en circulation',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => [
                    'rows' => 5,
                    'placeholder' => 'Décrivez le véhicule...',
                    'class' => 'form-control'
                ],
                'required' => false
            ])
            ->add('puissance_fiscale', IntegerType::class, [
                'label' => 'Puissance fiscale (CV)',
                'attr' => [
                    'placeholder' => 'Ex: 7',
                    'min' => 1,
                    'class' => 'form-control'
                ],
                'required' => false
            ])
            ->add('equipements', EntityType::class, [
                'class' => Equipement::class,
                'label' => 'Équipements disponibles',
                'choice_label' => 'nom',
                'multiple' => true,
                'expanded' => true, // Affiche des cases à cocher
                'required' => false,
                'attr' => ['class' => 'form-check'],
                'label_attr' => ['class' => 'form-check-label'],
                'choice_attr' => function() {
                    return ['class' => 'form-check-input'];
                },
            ])
            ->add('Condtion_generales', TextareaType::class, [
                'label' => 'Conditions générales',
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Conditions de location...',
                    'class' => 'form-control'
                ],
                'required' => false
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire',
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Commentaires internes...',
                    'class' => 'form-control'
                ],
                'required' => false
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Vehicule::class,
        ]);
    }
}