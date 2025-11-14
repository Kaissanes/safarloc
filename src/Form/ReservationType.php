<?php
namespace App\Form;

use App\Entity\Agence;
use App\Entity\Reservation;
use App\Entity\RESERVATIONOPTION;
use App\Entity\User;
use App\Entity\Vehicule;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isPublicMode = $options['mode_public'] ?? false;
        
        if ($isPublicMode) {
            $this->buildPublicForm($builder, $options);
        } else {
            $this->buildAdminForm($builder, $options);
        }
    }

    private function buildPublicForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date_debut', DateType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'html5' => true,
                'attr' => [
                    'class' => 'hidden-date-input',
                    'min' => date('Y-m-d')
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La date de début est obligatoire']),
                    new Callback([$this, 'validateDateDebut'])
                ]
            ])
            ->add('heure_debut', TimeType::class, [
                'label' => 'Heure de début',
                'widget' => 'single_text',
                'html5' => true,
                'attr' => [
                    'class' => 'hidden-time-input'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'L\'heure de début est obligatoire']),
                    new Callback([$this, 'validateHeureDebut'])
                ]
            ])
            ->add('date_fin', DateType::class, [
                'label' => 'Date de fin',
                'widget' => 'single_text',
                'html5' => true,
                'attr' => [
                    'class' => 'hidden-date-input',
                    'min' => date('Y-m-d')
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La date de fin est obligatoire']),
                    new Callback([$this, 'validateDateFin'])
                ]
            ])
            ->add('heure_fin', TimeType::class, [
                'label' => 'Heure de fin',
                'widget' => 'single_text',
                'html5' => true,
                'attr' => [
                    'class' => 'hidden-time-input'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'L\'heure de fin est obligatoire'])
                ]
            ])
            ->add('lieu_depart', TextType::class, [
                'label' => 'Lieu de départ',
                'attr' => [
                    'placeholder' => 'Ex: Agence Paris Centre',
                    'class' => 'form-input'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le lieu de départ est obligatoire'])
                ]
            ])
            ->add('lieu_retour', TextType::class, [
                'label' => 'Lieu de retour',
                'attr' => [
                    'placeholder' => 'Ex: Agence Paris Centre',
                    'class' => 'form-input'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le lieu de retour est obligatoire'])
                ]
            ])
            ->add('rESERVATIONOPTIONs', EntityType::class, [
                'class' => RESERVATIONOPTION::class,
                'choice_label' => function($option) {
                    return $option->getNom() . ' (+' . $option->getPrix() . '€/jour)';
                },
                'label' => 'Options additionnelles',
                'multiple' => true,
                'expanded' => true,
                'attr' => [
                    'class' => 'options-container'
                ],
                'required' => false,
                'choice_attr' => function($option) {
                    return ['data-price' => $option->getPrix()];
                }
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaires ou demandes particulières',
                'attr' => [
                    'placeholder' => 'Remarques particulières...',
                    'class' => 'form-textarea',
                    'rows' => 4
                ],
                'required' => false
            ])
        ;
    }

    public function validateDateDebut($value, ExecutionContextInterface $context)
    {
        if ($value === null) {
            return;
        }

        $today = new \DateTime();
        $today->setTime(0, 0, 0);

        $selectedDate = clone $value;
        $selectedDate->setTime(0, 0, 0);

        // Permettre la date d'aujourd'hui
        if ($selectedDate < $today) {
            $context->buildViolation('La date de début ne peut pas être dans le passé.')
                ->addViolation();
        }
    }

    public function validateHeureDebut($value, ExecutionContextInterface $context)
    {
        $formData = $context->getRoot()->getData();
        $dateDebut = $formData->getDateDebut();

        if ($dateDebut === null || $value === null) {
            return;
        }

        $today = new \DateTime();
        $selectedDateTime = new \DateTime($dateDebut->format('Y-m-d') . ' ' . $value->format('H:i:s'));

        // Si la date sélectionnée est aujourd'hui, vérifier que l'heure n'est pas passée
        if ($dateDebut->format('Y-m-d') === $today->format('Y-m-d')) {
            // Ajouter 1 heure de marge pour permettre la réservation
            $nowPlusOneHour = (new \DateTime())->modify('+1 hour');
            
            if ($selectedDateTime < $nowPlusOneHour) {
                $context->buildViolation('Pour une réservation aujourd\'hui, l\'heure de début doit être au moins 1 heure après l\'heure actuelle.')
                    ->addViolation();
            }
        }
    }

    public function validateDateFin($value, ExecutionContextInterface $context)
    {
        $formData = $context->getRoot()->getData();
        $dateDebut = $formData->getDateDebut();

        if ($dateDebut === null || $value === null) {
            return;
        }

        $dateDebutClone = clone $dateDebut;
        $dateDebutClone->setTime(0, 0, 0);

        $dateFinClone = clone $value;
        $dateFinClone->setTime(0, 0, 0);

        if ($dateFinClone < $dateDebutClone) {
            $context->buildViolation('La date de fin doit être ultérieure ou égale à la date de début.')
                ->addViolation();
        }
    }

    private function buildAdminForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('numero_reservation', TextType::class, [
                'label' => 'Numéro de réservation',
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('vehicule', EntityType::class, [
                'class' => Vehicule::class,
                'choice_label' => function(Vehicule $vehicule) {
                    return $vehicule->getMarque() . ' ' . $vehicule->getModele() . ' - ' . $vehicule->getImmatriculation();
                },
                'label' => 'Véhicule',
                'attr' => ['class' => 'form-select'],
                'constraints' => [new NotBlank()]
            ])
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => function(User $user) {
                    return $user->getNom() . ' ' . $user->getPrenom() . ' (' . $user->getEmail() . ')';
                },
                'label' => 'Client',
                'attr' => ['class' => 'form-select'],
                'constraints' => [new NotBlank()]
            ])
            ->add('date_debut', DateType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('heure_debut', TimeType::class, [
                'label' => 'Heure de début',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('date_fin', DateType::class, [
                'label' => 'Date de fin',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('heure_fin', TimeType::class, [
                'label' => 'Heure de fin',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('lieu_depart', TextType::class, [
                'label' => 'Lieu de départ',
                'attr' => ['class' => 'form-control']
            ])
            ->add('lieu_retour', TextType::class, [
                'label' => 'Lieu de retour',
                'attr' => ['class' => 'form-control']
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'En attente' => 'en_attente',
                    'Confirmée' => 'confirmée',
                    'En cours' => 'en_cours',
                    'Terminée' => 'terminée',
                    'Annulée' => 'annulée'
                ],
                'attr' => ['class' => 'form-select']
            ])
            ->add('prix_location', MoneyType::class, [
                'label' => 'Prix de location',
                'currency' => 'EUR',
                'attr' => ['class' => 'form-control'],
                'required' => false
            ])
            ->add('prix_total', MoneyType::class, [
                'label' => 'Prix total',
                'currency' => 'EUR',
                'attr' => ['class' => 'form-control'],
                'required' => false
            ])
            ->add('rESERVATIONOPTIONs', EntityType::class, [
                'class' => RESERVATIONOPTION::class,
                'choice_label' => 'nom',
                'label' => 'Options',
                'multiple' => true,
                'expanded' => false,
                'attr' => ['class' => 'form-select'],
                'required' => false
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire',
                'attr' => ['class' => 'form-control', 'rows' => 4],
                'required' => false
            ])
            ->add('agence', EntityType::class, [
                'class' => Agence::class,
                'choice_label' => 'nom',
                'label' => 'Agence',
                'attr' => ['class' => 'form-select'],
                'required' => false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
            'mode_public' => false,
            'user' => null,
            'vehicule' => null,
            'allow_extra_fields' => true
        ]);
        
        $resolver->setAllowedTypes('mode_public', 'bool');
        $resolver->setAllowedTypes('user', ['null', User::class]);
        $resolver->setAllowedTypes('vehicule', ['null', Vehicule::class]);
    }
}