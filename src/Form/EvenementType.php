<?php

namespace App\Form;

use App\Entity\Evenement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\Type;

class EvenementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre de l\'événement',
                'required' => false,
                'constraints' => [
                    new NotBlank(['message' => 'Le titre est obligatoire.']),
                    new Length([
                        'min' => 3,
                        'max' => 255,
                        'minMessage' => 'Le titre doit contenir au moins {{ limit }} caractères.',
                        'maxMessage' => 'Le titre ne peut pas dépasser {{ limit }} caractères.'
                    ])
                ]
            ])
            ->add('description', null, [
                'required' => false,
                'constraints' => [
                    new NotBlank(['message' => 'La description est obligatoire.']),
                    new Length([
                        'min' => 10,
                        'minMessage' => 'La description doit contenir au moins {{ limit }} caractères.'
                    ])
                ]
            ])
            ->add('date', DateTimeType::class, [
                'widget' => 'single_text',
                'label' => 'Date et heure',
                'required' => false,
                'constraints' => [
                    new NotBlank(['message' => 'La date est obligatoire.']),
                    new GreaterThanOrEqual([
                        'value' => 'now',
                        'message' => 'La date doit être dans le futur.'
                    ])
                ]
            ])
            ->add('prix', NumberType::class, [
                'label' => 'Prix (TND)',
                'required' => false,
                'invalid_message' => 'Veuillez entrer un nombre valide.',
                'constraints' => [
                    new NotBlank(['message' => 'Le prix est obligatoire.']),
                    new Positive(['message' => 'Le prix doit être positif.']),
                    new Type(['type' => 'numeric', 'message' => 'Le prix doit être un nombre.'])
                ]
            ])
            ->add('nbPlaces', null, [
                'label' => 'Nombre de places',
                'required' => false,
                'invalid_message' => 'Veuillez entrer un nombre valide.',
                'constraints' => [
                    new NotBlank(['message' => 'Le nombre de places est obligatoire.']),
                    new GreaterThanOrEqual([
                        'value' => 1,
                        'message' => 'Le nombre de places doit être au moins 1.'
                    ]),
                    new Type(['type' => 'integer', 'message' => 'Le nombre de places doit être un entier.'])
                ]
            ])
            ->add('image', FileType::class, [
                'label' => 'Affiche (Image JPG/PNG)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '2048k',
                        'mimeTypes' => ['image/jpeg', 'image/png'],
                        'mimeTypesMessage' => 'Format invalide (JPG/PNG uniquement)',
                    ])
                ],
            ])
            /* Intégration de tes catégories imposées */
            ->add('categorie', ChoiceType::class, [
                'label' => 'Catégorie',
                'choices'  => [
                    'Chant'            => 'Chant',
                    'Spectacle'        => 'Spectacle',
                    'Théâtre'          => 'Théâtre',
                    'Potterie'         => 'Potterie',
                    'Art Artisanale'   => 'Art artisanale',
                    'Danse'            => 'Danse',
                ],
                'placeholder' => 'Choisissez une catégorie',
                'required' => false,
                'constraints' => [
                    new NotBlank(['message' => 'La catégorie est obligatoire.'])
                ]
            ])
            ->add('lieu', null, [
                'required' => false,
                'constraints' => [
                    new NotBlank(['message' => 'Le lieu est obligatoire.'])
                ]
            ])
            ->add('motsCles', null, [
                'label' => 'Mots clés',
                'required' => false,
                'constraints' => [
                    new Length([
                        'max' => 500,
                        'maxMessage' => 'Les mots clés ne peuvent pas dépasser {{ limit }} caractères.'
                    ])
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Evenement::class,
        ]);
    }
}