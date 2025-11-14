<?php
namespace App\Form;

use App\Entity\Agence;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class AgenceType extends AbstractType
{
    public function __construct(private UserRepository $userRepo)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom de l\'agence',
                'attr' => [
                    'placeholder' => 'Ex: Agence Centre-Ville',
                    'class' => 'form-control',
                    'maxlength' => 100
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le nom de l\'agence est obligatoire']),
                    new Length([
                        'min' => 3,
                        'max' => 100,
                        'minMessage' => 'Le nom doit contenir au moins {{ limit }} caractères',
                        'maxMessage' => 'Le nom ne peut pas dépasser {{ limit }} caractères'
                    ])
                ]
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Adresse',
                'attr' => [
                    'placeholder' => 'Ex: 123 Avenue de la République',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'L\'adresse est obligatoire'])
                ]
            ])
            ->add('code_postal', TextType::class, [
                'label' => 'Code postal',
                'attr' => [
                    'placeholder' => 'Ex: 75001',
                    'class' => 'form-control',
                    'maxlength' => 10
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le code postal est obligatoire']),
                    new Regex([
                        'pattern' => '/^[0-9]{5}$/',
                        'message' => 'Le code postal doit contenir 5 chiffres'
                    ])
                ]
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'attr' => [
                    'placeholder' => 'Ex: Paris',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La ville est obligatoire'])
                ]
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Téléphone',
                'attr' => [
                    'placeholder' => 'Ex: 0123456789',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le téléphone est obligatoire']),
                    new Regex([
                        'pattern' => '/^[0-9]{10}$/',
                        'message' => 'Le numéro de téléphone doit contenir 10 chiffres'
                    ])
                ]
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'attr' => [
                    'placeholder' => 'Ex: agence@safarloc.com',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'L\'email est obligatoire']),
                    new Email(['message' => 'L\'email {{ value }} n\'est pas valide'])
                ]
            ])
            ->add('horaire_ouverture', TextType::class, [
                'label' => 'Heure d\'ouverture',
                'attr' => [
                    'placeholder' => 'Ex: 08:00',
                    'class' => 'form-control',
                    'pattern' => '^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'L\'heure d\'ouverture est obligatoire']),
                    new Regex([
                        'pattern' => '/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/',
                        'message' => 'Le format de l\'heure doit être HH:MM (ex: 08:00 ou 14:30)'
                    ])
                ],
                'help' => 'Format: HH:MM (ex: 08:00 ou 14:30)'
            ])
            ->add('horaire_fermeture', TextType::class, [
                'label' => 'Heure de fermeture',
                'attr' => [
                    'placeholder' => 'Ex: 18:00',
                    'class' => 'form-control',
                    'pattern' => '^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'L\'heure de fermeture est obligatoire']),
                    new Regex([
                        'pattern' => '/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/',
                        'message' => 'Le format de l\'heure doit être HH:MM (ex: 18:00 ou 19:30)'
                    ])
                ],
                'help' => 'Format: HH:MM (ex: 18:00 ou 19:30)'
            ])
            ->add('jours_ouverture', ChoiceType::class, [
                'label' => 'Jours d\'ouverture',
                'choices' => [
                    'Lundi' => 'lundi',
                    'Mardi' => 'mardi',
                    'Mercredi' => 'mercredi',
                    'Jeudi' => 'jeudi',
                    'Vendredi' => 'vendredi',
                    'Samedi' => 'samedi',
                    'Dimanche' => 'dimanche'
                ],
                'multiple' => true,
                'expanded' => true,
                'attr' => [
                    'class' => 'jours-checkbox'
                ],
                'help' => 'Sélectionnez les jours où l\'agence est ouverte'
            ])
            ->add('siret', TextType::class, [
                'label' => 'Numéro SIRET',
                'attr' => [
                    'placeholder' => 'Ex: 12345678901234',
                    'class' => 'form-control',
                    'maxlength' => 14
                ],
                'required' => false,
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[0-9]{14}$/',
                        'message' => 'Le SIRET doit contenir 14 chiffres'
                    ])
                ],
                'help' => 'Numéro SIRET à 14 chiffres'
            ])
            ->add('responsable', TextType::class, [
                'label' => 'Responsable',
                'attr' => [
                    'placeholder' => 'Ex: Jean Dupont',
                    'class' => 'form-control'
                ],
                'required' => false
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Ouverte' => 'ouverte',
                    'Fermée temporairement' => 'fermee_temporairement',
                    'Fermée définitivement' => 'fermee_definitivement',
                    'En maintenance' => 'maintenance'
                ],
                'attr' => [
                    'class' => 'form-select'
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => [
                    'placeholder' => 'Décrivez l\'agence, ses services, son emplacement...',
                    'class' => 'form-control',
                    'rows' => 5
                ],
                'required' => false,
                'help' => 'Informations complémentaires sur l\'agence'
            ])
            // -------- Champ utilisateur (One-To-One) --------
            ->add('user', EntityType::class, [
                'class'       => User::class,
                'label'       => 'Utilisateur associé',
                'placeholder' => '— Sélectionner un utilisateur —',
                'choice_label'=> function (User $u) {
                    // Adapte selon tes getters (NomComplet + Email)
                    return sprintf('%s (%s)', $u->getNomComplet(), $u->getEmail());
                },
                /**
                 * One-To-One : on liste uniquement les users SANS agence.
                 * En édition, on réinclut l'utilisateur déjà lié à l'agence via l’option 'current_user_id'.
                 */
                'query_builder' => function () use ($options) {
                    $qb = $this->userRepo->createQueryBuilder('u')
                        ->leftJoin('u.agence', 'a')
                        ->where('a IS NULL');

                    if (!empty($options['current_user_id'])) {
                        $qb->orWhere('u.id = :current')
                           ->setParameter('current', $options['current_user_id']);
                    }

                    return $qb->orderBy('u.prenom', 'ASC')
                              ->addOrderBy('u.nom', 'ASC');
                },
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez choisir l’utilisateur propriétaire de cette agence.'])
                ],
                'attr' => [
                    'class' => 'form-select'
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class'       => Agence::class,
            /**
             * Utilisé en mode édition pour garder visible l’utilisateur déjà lié,
             * sinon le filtre "a IS NULL" le masquerait.
             */
            'current_user_id'  => null,
        ]);
    }
}
