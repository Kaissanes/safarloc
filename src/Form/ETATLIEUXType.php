<?php
namespace App\Form;

use App\Entity\ETATLIEUX;
use App\Entity\Reservation;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class ETATLIEUXType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('reservation', EntityType::class, [
                'class' => Reservation::class,
                'choice_label' => 'id',
                'label' => 'Réservation',
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sélectionnez une réservation',
                'constraints' => [
                    new NotBlank(['message' => 'La réservation est obligatoire'])
                ]
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type d\'état des lieux',
                'choices' => [
                    'État des lieux d\'entrée' => 'entree',
                    'État des lieux de sortie' => 'sortie'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'Le type est obligatoire'])
                ]
            ])
            ->add('date_etat', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new NotBlank(['message' => 'La date est obligatoire'])
                ]
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'En cours' => 'en_cours',
                    'Complété' => 'complete',
                    'Validé' => 'valide'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'Le statut est obligatoire'])
                ]
            ])
            ->add('kilometrage', TextType::class, [
                'label' => 'Kilométrage',
                'attr' => [
                    'placeholder' => 'Ex: 50000',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le kilométrage est obligatoire'])
                ]
            ])
            ->add('niveau_carburant', ChoiceType::class, [
                'label' => 'Niveau de carburant',
                'choices' => [
                    'Vide' => '0',
                    '1/4' => '25',
                    '1/2' => '50',
                    '3/4' => '75',
                    'Plein' => '100'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'Le niveau de carburant est obligatoire'])
                ]
            ])
            ->add('niveau_huile', ChoiceType::class, [
                'label' => 'Niveau d\'huile',
                'choices' => [
                    'Bas' => 'bas',
                    'Moyen' => 'moyen',
                    'Correct' => 'correct'
                ],
                'attr' => ['class' => 'form-select'],
                'required' => false
            ])
            ->add('niveau_eau', ChoiceType::class, [
                'label' => 'Niveau d\'eau',
                'choices' => [
                    'Bas' => 'bas',
                    'Moyen' => 'moyen',
                    'Correct' => 'correct'
                ],
                'attr' => ['class' => 'form-select'],
                'required' => false
            ])
            ->add('niveau_liquide_refroidissemen', ChoiceType::class, [
                'label' => 'Liquide de refroidissement',
                'choices' => [
                    'Bas' => 'bas',
                    'Moyen' => 'moyen',
                    'Correct' => 'correct'
                ],
                'attr' => ['class' => 'form-select'],
                'required' => false
            ])
            ->add('niveau_liquide_frein', ChoiceType::class, [
                'label' => 'Liquide de frein',
                'choices' => [
                    'Bas' => 'bas',
                    'Moyen' => 'moyen',
                    'Correct' => 'correct'
                ],
                'attr' => ['class' => 'form-select'],
                'required' => false
            ])
            ->add('niveau_lave_pare_brise', ChoiceType::class, [
                'label' => 'Lave-pare-brise',
                'choices' => [
                    'Vide' => 'vide',
                    'Bas' => 'bas',
                    'Correct' => 'correct'
                ],
                'attr' => ['class' => 'form-select'],
                'required' => false
            ])
            ->add('niveau_liquide_direction_assistee', ChoiceType::class, [
                'label' => 'Liquide direction assistée',
                'choices' => [
                    'Bas' => 'bas',
                    'Moyen' => 'moyen',
                    'Correct' => 'correct'
                ],
                'attr' => ['class' => 'form-select'],
                'required' => false
            ])
            ->add('etat_carrosserie', ChoiceType::class, [
                'label' => 'État de la carrosserie',
                'choices' => [
                    'Excellent' => 'excellent',
                    'Bon' => 'bon',
                    'Moyen' => 'moyen',
                    'Mauvais' => 'mauvais'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'L\'état de la carrosserie est obligatoire'])
                ]
            ])
            ->add('etat_interieur', ChoiceType::class, [
                'label' => 'État de l\'intérieur',
                'choices' => [
                    'Excellent' => 'excellent',
                    'Bon' => 'bon',
                    'Moyen' => 'moyen',
                    'Mauvais' => 'mauvais'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'L\'état de l\'intérieur est obligatoire'])
                ]
            ])
            ->add('etat_siege', ChoiceType::class, [
                'label' => 'État des sièges',
                'choices' => [
                    'Excellent' => 'excellent',
                    'Bon' => 'bon',
                    'Moyen' => 'moyen',
                    'Mauvais' => 'mauvais'
                ],
                'attr' => ['class' => 'form-select'],
                'required' => false
            ])
            ->add('etat_pneumatiques', ChoiceType::class, [
                'label' => 'État des pneumatiques',
                'choices' => [
                    'Excellent' => 'excellent',
                    'Bon' => 'bon',
                    'Moyen' => 'moyen',
                    'Mauvais' => 'mauvais'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'L\'état des pneumatiques est obligatoire'])
                ]
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaires',
                'attr' => [
                    'placeholder' => 'Observations particulières...',
                    'class' => 'form-control',
                    'rows' => 5
                ],
                'required' => false
            ])
            ->add('photoFiles', FileType::class, [
                'label' => 'Photos du véhicule',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => [
                    'class' => 'form-control',
                    'accept' => 'image/*'
                ],
                'help' => 'Ajoutez plusieurs photos du véhicule'
            ])
            ->add('signature_client', TextType::class, [
                'label' => 'Signature client',
                'attr' => [
                    'placeholder' => 'Nom complet du client',
                    'class' => 'form-control'
                ],
                'required' => false
            ])
            ->add('signature_agent', TextType::class, [
                'label' => 'Signature agent',
                'attr' => [
                    'placeholder' => 'Nom complet de l\'agent',
                    'class' => 'form-control'
                ],
                'required' => false
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ETATLIEUX::class,
        ]);
    }
}