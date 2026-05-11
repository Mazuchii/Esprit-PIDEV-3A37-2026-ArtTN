<?php

namespace App\Form;

use App\Entity\ForumCommunity;
use App\Entity\ForumPost;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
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
                    'placeholder' => 'Donnez un titre clair a votre post',
                    'class' => 'form-control',
                    'maxlength' => 100,
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Le titre est obligatoire.',
                    ]),
                    new Length([
                        'min' => 3,
                        'minMessage' => 'Le titre doit contenir au moins {{ limit }} caracteres.',
                        'max' => 100,
                        'maxMessage' => 'Le titre ne peut pas depasser {{ limit }} caracteres.',
                    ]),
                ],
            ])
            ->add('postContent', TextareaType::class, [
                'label' => 'Contenu',
                'attr' => [
                    'placeholder' => 'Partagez vos pensees, questions ou liens vers votre oeuvre...',
                    'rows' => 10,
                    'class' => 'form-control',
                    'maxlength' => 5000,
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Le contenu est obligatoire.',
                    ]),
                    new Length([
                        'min' => 10,
                        'minMessage' => 'Le contenu doit contenir au moins {{ limit }} caracteres.',
                        'max' => 5000,
                        'maxMessage' => 'Le contenu ne peut pas depasser {{ limit }} caracteres.',
                    ]),
                ],
            ])
            ->add('postCommunity', EntityType::class, [
                'label' => 'Choisir une categorie',
                'class' => ForumCommunity::class,
                'choice_label' => 'name',
                'placeholder' => 'General',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                ],
            ])
            ->add('image', FileType::class, [
                'label' => 'Ajouter une image (optionnel)',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'accept' => 'image/png,image/jpeg,image/gif,image/bmp,image/webp',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/png',
                            'image/jpeg',
                            'image/gif',
                            'image/bmp',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Veuillez importer une image valide.',
                    ]),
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
