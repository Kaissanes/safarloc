<?php

namespace App\Form;

use App\Entity\NOTIFICATION;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class NOTIFICATIONType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre')
            ->add('Message')
            ->add('type')
            ->add('date_envoie')
            ->add('statut')
            ->add('priorite')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => NOTIFICATION::class,
        ]);
    }
}
