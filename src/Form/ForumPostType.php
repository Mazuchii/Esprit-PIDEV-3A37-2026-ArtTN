<?php

namespace App\Form;

use App\Entity\ForumPost;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class ForumPostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('postTitle', TextType::class, [
                'label' => 'Titre *',
                'attr' => [
                    'placeholder' => 'Donnez un titre clair à votre post',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Le titre est obligatoire.',
                    ]),
                    new Length([
                        'min' => 3,
                        'minMessage' => 'Le titre doit contenir au moins {{ limit }} caractères.',
                        'max' => 255,
                        'maxMessage' => 'Le titre ne peut pas dépasser {{ limit }} caractères.',
                    ]),
                ],
            ])
            ->add('postContent', TextareaType::class, [
                'label' => 'Contenu',
                'attr' => [
                    'placeholder' => 'Partagez vos pensées, questions ou lien vers votre �"uvre...',
                    'rows' => 10,
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Le contenu est obligatoire.',
                    ]),
                    new Length([
                        'min' => 10,
                        'minMessage' => 'Le contenu doit contenir au moins {{ limit }} caractères.',
                        'max' => 10000,
                        'maxMessage' => 'Le contenu ne peut pas dépasser {{ limit }} caractères.',
                    ]),
                ],
            ])
            ->add('community', ChoiceType::class, [
                'label' => 'Choisir une communauté',
                'mapped' => false,
                'choices' => [
                    'Art.tn Forum (Communauté principale)' => 'Art.tn Forum',
                    'Peinture Tunisie' => 'Peinture Tunisie',
                    'Sculpture TN' => 'Sculpture TN',
                    'Photo Tunisie' => 'Photo Tunisie',
                    'Art Digital TN' => 'Art Digital TN',
                ],
                'attr' => [
                    'class' => 'form-control'
                ],
            ])

            ->add('image', FileType::class, [
                'label' => 'Ajouter une image (optionnel)',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'accept' => 'image/*',
                    'class' => 'form-control'
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ForumPost::class,
        ]);
    }
}
