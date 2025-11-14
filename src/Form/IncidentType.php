<?php
namespace App\Form;

use App\Entity\Incident;
use App\Entity\Reservation;
use App\Entity\Vehicule;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class IncidentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('vehicule', EntityType::class, [
                'class' => Vehicule::class,
                'choice_label' => function(Vehicule $vehicule) {
                    return $vehicule->getMarque() . ' ' . $vehicule->getModele() . ' (' . $vehicule->getImmatriculation() . ')';
                },
                'label' => 'Véhicule concerné',
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sélectionnez un véhicule',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez sélectionner un véhicule'])
                ]
            ])
            ->add('reservation', EntityType::class, [
                'class' => Reservation::class,
                'choice_label' => function(Reservation $reservation) {
                    return 'Réservation #' . $reservation->getId();
                },
                'label' => 'Réservation associée',
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Aucune réservation',
                'required' => false
            ])
            ->add('date', DateTimeType::class, [
                'label' => 'Date et heure de l\'incident',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new NotBlank(['message' => 'La date est obligatoire'])
                ]
            ])
            ->add('gravite', ChoiceType::class, [
                'label' => 'Niveau de gravité',
                'choices' => [
                    'Mineure' => 'mineure',
                    'Moyenne' => 'moyenne',
                    'Grave' => 'grave',
                    'Critique' => 'critique'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'La gravité est obligatoire'])
                ]
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Déclaré' => 'declare',
                    'En cours de traitement' => 'en_cours',
                    'Résolu' => 'resolu',
                    'Clos' => 'clos'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'Le statut est obligatoire'])
                ]
            ])
            ->add('lieu', TextType::class, [
                'label' => 'Lieu de l\'incident',
                'attr' => [
                    'placeholder' => 'Ex: Parking de l\'agence...',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le lieu est obligatoire'])
                ]
            ])
            ->add('kilometrage', IntegerType::class, [
                'label' => 'Kilométrage',
                'attr' => [
                    'placeholder' => 'Ex: 85000',
                    'class' => 'form-control',
                    'min' => 0
                ],
                'required' => false,
                'constraints' => [
                    new PositiveOrZero(['message' => 'Le kilométrage doit être positif'])
                ]
            ])
            ->add('detail', TextareaType::class, [
                'label' => 'Description détaillée',
                'attr' => [
                    'placeholder' => 'Décrivez l\'incident en détail...',
                    'class' => 'form-control',
                    'rows' => 6
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La description est obligatoire'])
                ]
            ])
            ->add('numeroIncident', TextType::class, [
                'label' => 'Numéro d\'incident',
                'attr' => [
                    'placeholder' => 'Généré automatiquement',
                    'class' => 'form-control'
                ],
                'required' => false
            ])
            ->add('photo', FileType::class, [
                'label' => 'Photo(s)',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => [
                    'class' => 'form-control',
                    'accept' => 'image/*'
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Incident::class,
        ]);
    }
}