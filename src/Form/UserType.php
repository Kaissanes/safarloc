<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
{
    $builder
        ->add('email', EmailType::class)
        ->add('roles', ChoiceType::class, [
            'choices' => [
                'Utilisateur' => 'ROLE_USER',
                'Administrateur' => 'ROLE_ADMIN',
                'Modérateur' => 'ROLE_MODERATOR',
                'Agence' => 'ROLE_AGENCE',
            ],
            'multiple' => true,
            'expanded' => true,
            'label' => 'Rôles'
        ])
        ->add('password', PasswordType::class)
        ->add('nom', TextType::class)
        ->add('prenom', TextType::class)
        ->add('telephone', TelType::class, ['required' => false])
        ->add('isVerified', CheckboxType::class, ['required' => false])
        // SUPPRIMEZ createdAt et updatedAt
        ->add('date_naissance', DateType::class, [
            'widget' => 'single_text',
            'required' => false
        ])
        ->add('adresse', TextType::class, ['required' => false])
        ->add('ville', TextType::class, ['required' => false])
        ->add('code_postal', TextType::class, ['required' => false])
        ->add('pays', TextType::class, ['required' => false])
        ->add('numero_permis', TextType::class, ['required' => false])
        ->add('date_expiration_permis', DateType::class, [
            'widget' => 'single_text',
            'required' => false
        ])
        ->add('pays_permis', TextType::class, ['required' => false])
        ->add('photo_profil', TextType::class, ['required' => false])
        ->add('date_inscription', DateType::class, [
            'widget' => 'single_text',
            'required' => false
        ])
        ->add('statut', ChoiceType::class, [
            'choices' => [
                'Actif' => 'actif',
                'Inactif' => 'inactif',
                'Suspendu' => 'suspendu'
            ],
            'required' => false,
            'placeholder' => 'Choisir un statut'
        ])
        ->add('resetToken', TextType::class, ['required' => false])
        ->add('resetTokenExpiresAt', DateTimeType::class, [
            'widget' => 'single_text',
            'required' => false
        ])
        ->add('piece_identite', TextType::class, ['required' => false])
        ->add('permis_conduire', TextType::class, ['required' => false])
        ->add('verificationCode', TextType::class, ['required' => false])
        ->add('verificationCodeExpiresAt', DateTimeType::class, [
            'widget' => 'single_text',
            'required' => false
        ])
        ->add('verificationCodeSentAt', DateTimeType::class, [
            'widget' => 'single_text',
            'required' => false
        ]);
}

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}