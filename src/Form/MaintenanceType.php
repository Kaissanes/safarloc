<?php
namespace App\Form;

use App\Entity\Maintenance;
use App\Entity\Vehicule;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class MaintenanceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('vehicule', EntityType::class, [
                'class' => Vehicule::class,
                'choice_label' => function(Vehicule $vehicule) {
                    return $vehicule->getMarque() . ' ' . $vehicule->getModele() . ' (' . $vehicule->getImmatriculation() . ')';
                },
                'label' => 'Véhicule',
                'attr' => [
                    'class' => 'form-select'
                ],
                'placeholder' => 'Sélectionnez un véhicule',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez sélectionner un véhicule'])
                ]
            ])
            ->add('date_debut', DateType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'attr' => [
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La date de début est obligatoire'])
                ]
            ])
            ->add('date_fin', DateType::class, [
                'label' => 'Date de fin (prévue ou réelle)',
                'widget' => 'single_text',
                'attr' => [
                    'class' => 'form-control'
                ],
                'required' => false,
                'help' => 'Laissez vide si la maintenance est en cours'
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Planifiée' => 'planifiee',
                    'En cours' => 'en_cours',
                    'Terminée' => 'terminee',
                    'Annulée' => 'annulee'
                ],
                'attr' => [
                    'class' => 'form-select'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le statut est obligatoire'])
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description de l\'intervention',
                'attr' => [
                    'placeholder' => 'Décrivez les travaux effectués ou à effectuer...',
                    'class' => 'form-control',
                    'rows' => 5
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La description est obligatoire'])
                ]
            ])
            ->add('garage', TextType::class, [
                'label' => 'Garage / Prestataire',
                'attr' => [
                    'placeholder' => 'Ex: Garage Martin',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le nom du garage est obligatoire'])
                ]
            ])
            ->add('cout', MoneyType::class, [
                'label' => 'Coût de la maintenance',
                'currency' => 'EUR',
                'attr' => [
                    'placeholder' => 'Ex: 250',
                    'class' => 'form-control',
                    'step' => '0.01'
                ],
                'required' => false,
                'help' => 'Coût total HT ou TTC selon votre gestion',
                'constraints' => [
                    new PositiveOrZero(['message' => 'Le coût doit être positif ou zéro'])
                ]
            ])
            ->add('prochain_entretien_km', IntegerType::class, [
                'label' => 'Prochain entretien (km)',
                'attr' => [
                    'placeholder' => 'Ex: 150000',
                    'class' => 'form-control',
                    'min' => 0
                ],
                'required' => false,
                'help' => 'Kilométrage du prochain entretien recommandé',
                'constraints' => [
                    new PositiveOrZero(['message' => 'Le kilométrage doit être positif ou zéro'])
                ]
            ])
            ->add('prochain_entretien_date', DateType::class, [
                'label' => 'Prochain entretien (date)',
                'widget' => 'single_text',
                'attr' => [
                    'class' => 'form-control'
                ],
                'required' => false,
                'help' => 'Date du prochain entretien recommandé'
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Maintenance::class,
        ]);
    }
}