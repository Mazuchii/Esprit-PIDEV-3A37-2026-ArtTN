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
                'disabled' => true,
                'attr' => ['placeholder' => 'ID auto-rempli'],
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
                        'maxSize' => '5M',
                    ])
                ],
                'attr' => [
                    'accept' => '.pdf',
                    'class' => 'form-control'
                ]
            ])
            ->add('lettre_motivation', TextareaType::class, [
                'label' => 'Lettre de motivation',
                'required' => false,
                'attr' => ['rows' => 5, 'placeholder' => 'D�f©crivez votre motivation...'],
            ])
            ->add('offre', EntityType::class, [
                'class' => OfferJob::class,
                'choice_label' => 'titre',
                'label' => 'Poste vis�f©',
                'placeholder' => 'S�f©lectionnez un poste',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DemandeJob::class,
            'validation_groups' => false, // Disable automatic entity validation
        ]);
    }
}
