<?php
namespace App\Form;

use App\Entity\Reservation;
use App\Entity\RESERVATIONOPTION;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class ReservationPublicType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date_debut', DateType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'attr' => [
                    'class' => 'form-control',
                    'min' => date('Y-m-d') // Ne pas permettre les dates passées
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La date de début est obligatoire'])
                ]
            ])
            ->add('heure_debut', TimeType::class, [
                'label' => 'Heure de début',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new NotBlank(['message' => 'L\'heure de début est obligatoire'])
                ]
            ])
            ->add('date_fin', DateType::class, [
                'label' => 'Date de fin',
                'widget' => 'single_text',
                'attr' => [
                    'class' => 'form-control',
                    'min' => date('Y-m-d')
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La date de fin est obligatoire'])
                ]
            ])
            ->add('heure_fin', TimeType::class, [
                'label' => 'Heure de fin',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new NotBlank(['message' => 'L\'heure de fin est obligatoire'])
                ]
            ])
            ->add('lieu_depart', TextType::class, [
                'label' => 'Lieu de départ',
                'attr' => [
                    'placeholder' => 'Ex: Agence Paris Centre',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le lieu de départ est obligatoire'])
                ]
            ])
            ->add('lieu_retour', TextType::class, [
                'label' => 'Lieu de retour',
                'attr' => [
                    'placeholder' => 'Ex: Agence Paris Centre',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le lieu de retour est obligatoire'])
                ]
            ])
            ->add('rESERVATIONOPTIONs', EntityType::class, [
                'class' => RESERVATIONOPTION::class,
                'choice_label' => function($option) {
                    return $option->getNom() . ' (+' . $option->getPrix() . '€)';
                },
                'label' => 'Options additionnelles',
                'multiple' => true,
                'expanded' => true,
                'attr' => ['class' => 'form-check'],
                'required' => false
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaires ou demandes particulières',
                'attr' => [
                    'placeholder' => 'Remarques particulières...',
                    'class' => 'form-control',
                    'rows' => 4
                ],
                'required' => false
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}