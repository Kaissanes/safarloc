<?php

namespace App\Form;

use App\Entity\Carburant;
use App\Entity\Reservation;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CarburantType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('reservation', EntityType::class, [
                'class' => Reservation::class,
                'choice_label' => function(Reservation $reservation) {
                    $vehicule = $reservation->getVehicule();
                    
                    // Version sécurisée sans client
                    return sprintf(
                        'Rés. #%d - %s - %s',
                        $reservation->getId(),
                        $vehicule ? $vehicule->getImmatriculation() : 'N/A',
                        $reservation->getDateDebut() ? $reservation->getDateDebut()->format('d/m/Y') : 'N/A'
                    );
                },
                'label' => 'Réservation',
                'placeholder' => 'Sélectionnez une réservation',
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'La réservation est obligatoire'])
                ]
            ])
            
            ->add('date', DateTimeType::class, [
                'widget' => 'single_text',
                'label' => 'Date et heure',
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'La date est obligatoire']),
                    new Assert\LessThanOrEqual([
                        'value' => 'now',
                        'message' => 'La date ne peut pas être dans le futur'
                    ])
                ]
            ])
            
            ->add('type', ChoiceType::class, [
                'label' => 'Type d\'enregistrement',
                'choices' => [
                    'Déclaration' => 'declaration',
                    'Plein' => 'plein',
                    'Appoint' => 'appoint',
                    'Contrôle' => 'controle'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le type est obligatoire'])
                ]
            ])
            
            ->add('niveauCarburant', NumberType::class, [
                'label' => 'Niveau de carburant (%)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'step' => '0.1',
                    'min' => '0',
                    'max' => '100',
                    'placeholder' => 'Ex: 75.5'
                ],
                'constraints' => [
                    new Assert\Range([
                        'min' => 0,
                        'max' => 100,
                        'notInRangeMessage' => 'Le niveau doit être entre {{ min }}% et {{ max }}%'
                    ])
                ],
                'help' => 'Niveau du réservoir en pourcentage (0-100%)'
            ])
            
            ->add('quantite', NumberType::class, [
                'label' => 'Quantité (litres)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'step' => '0.01',
                    'min' => '0',
                    'placeholder' => 'Ex: 45.50'
                ],
                'constraints' => [
                    new Assert\Positive(['message' => 'La quantité doit être positive']),
                    new Assert\Range([
                        'min' => 0.01,
                        'max' => 500,
                        'notInRangeMessage' => 'La quantité doit être entre {{ min }} et {{ max }} litres'
                    ])
                ]
            ])
            
            ->add('coutTotal', NumberType::class, [
                'label' => 'Coût total (€)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'step' => '0.01',
                    'placeholder' => 'Ex: 80.50'
                ]
            ])
            
            ->add('kilometrage', IntegerType::class, [
                'label' => 'Kilométrage',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'min' => '0',
                    'placeholder' => 'Ex: 125000'
                ],
                'constraints' => [
                    new Assert\PositiveOrZero(['message' => 'Le kilométrage doit être positif'])
                ]
            ])
            
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => 'Observations, remarques, anomalies...'
                ]
            ])
        ;
        
        // Event listener pour mettre à jour updatedAt
        $builder->addEventListener(FormEvents::SUBMIT, function (FormEvent $event) {
            $carburant = $event->getData();
            
            if ($carburant instanceof Carburant && $carburant->getId()) {
                $carburant->setUpdatedAt(new \DateTime());
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Carburant::class,
            'attr' => [
                'class' => 'carburant-form',
                'novalidate' => 'novalidate'
            ]
        ]);
    }
}