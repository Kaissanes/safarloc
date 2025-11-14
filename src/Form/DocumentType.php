<?php
// src/Form/DocumentType.php

namespace App\Form;

use App\Entity\Document;
use App\Entity\Vehicule;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class DocumentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('Vehicule', EntityType::class, [
                'class' => Vehicule::class,
                'choice_label' => function(Vehicule $vehicule) {
                    return $vehicule->getMarque() . ' ' . $vehicule->getModele() . ' (' . $vehicule->getImmatriculation() . ')';
                },
                'label' => 'Véhicule',
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sélectionnez un véhicule',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez sélectionner un véhicule'])
                ]
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type de document',
                'choices' => [
                    'Carte grise' => 'carte_grise',
                    'Assurance' => 'assurance',
                    'Contrôle technique' => 'controle_technique',
                    'Certificat de conformité' => 'certificat_conformite',
                    'Contrat de location' => 'contrat_location',
                    'Facture d\'achat' => 'facture_achat',
                    'Manuel d\'utilisation' => 'manuel_utilisation',
                    'Carnet d\'entretien' => 'carnet_entretien',
                    'Autre' => 'autre'
                ],
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sélectionnez le type',
                'constraints' => [
                    new NotBlank(['message' => 'Le type de document est obligatoire'])
                ]
            ])
            ->add('nom_fichier', TextType::class, [
                'label' => 'Nom du document',
                'attr' => [
                    'placeholder' => 'Ex: Assurance 2024',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Le nom est obligatoire'])
                ]
            ])
            ->add('fichier', FileType::class, [
                'label' => 'Fichier (PDF, Image)',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'accept' => '.pdf,.jpg,.jpeg,.png'
                ],
                'help' => 'Formats acceptés: PDF, JPG, PNG (max 10MB)',
                'constraints' => [
                    new File([
                        'maxSize' => '10M',
                        'mimeTypes' => [
                            'application/pdf',
                            'image/jpeg',
                            'image/png',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier valide (PDF, JPG ou PNG)',
                    ])
                ]
            ])
            ->add('date_expiration', DateType::class, [
                'label' => 'Date d\'expiration',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'required' => false,
                'help' => 'Date à laquelle le document expire (optionnel)'
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Valide' => 'valide',
                    'Expiré' => 'expire',
                    'À renouveler' => 'a_renouveler',
                    'En attente' => 'en_attente'
                ],
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new NotBlank(['message' => 'Le statut est obligatoire'])
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Document::class,
        ]);
    }
}