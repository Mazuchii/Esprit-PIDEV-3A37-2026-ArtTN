<?php

namespace App\Form;

use App\Entity\DemandeJob;
use App\Entity\OfferJob;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\File;

class DemandeJobType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('candidat_id', TextType::class, [
                'label' => 'ID Candidat',
                'attr' => ['placeholder' => 'Entrez l\'ID du candidat'],
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(['min' => 1, 'max' => 255]),
                ],
            ])
            ->add('cv_url', FileType::class, [
                'label' => 'CV (PDF)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '1024k',
                        'mimeTypes' => [
                            'application/pdf',
                            'application/x-pdf',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader un document PDF valide',
                    ])
                ],
            ])
            ->add('lettre_motivation', TextareaType::class, [
                'label' => 'Lettre de motivation',
                'attr' => ['rows' => 5, 'placeholder' => 'Décrivez votre motivation...'],
            ])
            ->add('offre', EntityType::class, [
                'class' => OfferJob::class,
                'choice_label' => 'titre',
                'label' => 'Poste visé',
                'placeholder' => 'Sélectionnez un poste',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DemandeJob::class,
        ]);
    }
}
