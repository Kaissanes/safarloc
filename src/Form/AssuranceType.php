<?php
namespace App\Form;

use App\Entity\Assurance;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class AssuranceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom de l\'assurance',
                'attr' => [
                    'placeholder' => 'Ex: Assurance Premium',
                    'class' => 'form-control',
                    'maxlength' => 100
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le nom de l\'assurance est obligatoire']),
                    new Length([
                        'min' => 3,
                        'max' => 100,
                        'minMessage' => 'Le nom doit contenir au moins {{ limit }} caractères',
                        'maxMessage' => 'Le nom ne peut pas dépasser {{ limit }} caractères'
                    ])
                ]
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type d\'assurance',
                'choices' => [
                    'Basique' => 'basique',
                    'Standard' => 'standard',
                    'Premium' => 'premium',
                    'Tous risques' => 'tous_risques'
                ],
                'attr' => [
                    'class' => 'form-select'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le type d\'assurance est obligatoire'])
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => [
                    'placeholder' => 'Décrivez les garanties et conditions de cette assurance...',
                    'class' => 'form-control',
                    'rows' => 5
                ],
                'required' => false,
                'help' => 'Détails sur les garanties et couvertures'
            ])
            ->add('prix_jour', MoneyType::class, [
                'label' => 'Prix par jour',
                'currency' => 'EUR',
                'attr' => [
                    'placeholder' => 'Ex: 15',
                    'class' => 'form-control',
                    'step' => '0.01'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le prix par jour est obligatoire']),
                    new PositiveOrZero(['message' => 'Le prix doit être positif ou zéro'])
                ]
            ])
            ->add('franchise', MoneyType::class, [
                'label' => 'Franchise',
                'currency' => 'EUR',
                'attr' => [
                    'placeholder' => 'Ex: 500',
                    'class' => 'form-control',
                    'step' => '0.01'
                ],
                'help' => 'Montant de la franchise en cas de sinistre',
                'constraints' => [
                    new NotBlank(['message' => 'La franchise est obligatoire']),
                    new PositiveOrZero(['message' => 'La franchise doit être positive ou zéro'])
                ]
            ])
            ->add('couverture_dommages', CheckboxType::class, [
                'label' => 'Couverture des dommages',
                'required' => false,
                'attr' => [
                    'class' => 'form-check-input'
                ],
                'help' => 'Couvre les dommages au véhicule'
            ])
            ->add('couverture_vol', CheckboxType::class, [
                'label' => 'Couverture vol',
                'required' => false,
                'attr' => [
                    'class' => 'form-check-input'
                ],
                'help' => 'Couvre le vol du véhicule'
            ])
            ->add('assistance_24h', CheckboxType::class, [
                'label' => 'Assistance 24h/24',
                'required' => false,
                'attr' => [
                    'class' => 'form-check-input'
                ],
                'help' => 'Service d\'assistance disponible 24h/24 et 7j/7'
            ])
            ->add('vehicule_remplacement', CheckboxType::class, [
                'label' => 'Véhicule de remplacement',
                'required' => false,
                'attr' => [
                    'class' => 'form-check-input'
                ],
                'help' => 'Fourniture d\'un véhicule de remplacement en cas de panne'
            ])
            ->add('conducteur_supplementaire', CheckboxType::class, [
                'label' => 'Conducteur supplémentaire',
                'required' => false,
                'attr' => [
                    'class' => 'form-check-input'
                ],
                'help' => 'Permet d\'ajouter un conducteur supplémentaire'
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Assurance::class,
        ]);
    }
}