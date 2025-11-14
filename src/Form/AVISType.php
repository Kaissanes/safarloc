<?php

namespace App\Form;

use App\Entity\AVIS;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AVISType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('commentaire')
            ->add('note')
            ->add('date_avis')
            ->add('statut')
            ->add('reponse_agence')
            ->add('date_reponse')
            ->add('user')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AVIS::class,
        ]);
    }
}
