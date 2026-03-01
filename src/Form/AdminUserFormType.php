<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class AdminUserFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'admin@example.com'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => "L'email est obligatoire."]),
                    new Assert\Email(['message' => "L'email '{{ value }}' n'est pas valide."]),
                    new Assert\Length([
                        'max' => 180,
                        'maxMessage' => "L'email ne peut pas dépasser {{ limit }} caractères."
                    ])
                ]
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Dupont'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => "Le nom est obligatoire."]),
                    new Assert\Length([
                        'min' => 2,
                        'max' => 100,
                        'minMessage' => "Le nom doit contenir au moins {{ limit }} caractères.",
                        'maxMessage' => "Le nom ne peut pas dépasser {{ limit }} caractères."
                    ]),
                    new Assert\Regex([
                        'pattern' => "/^[a-zA-Z�?-ÿ\s'-]+$/",
                        'message' => "Le nom ne peut contenir que des lettres, espaces, apostrophes et tirets."
                    ])
                ]
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Jean'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => "Le prénom est obligatoire."]),
                    new Assert\Length([
                        'min' => 2,
                        'max' => 100,
                        'minMessage' => "Le prénom doit contenir au moins {{ limit }} caractères.",
                        'maxMessage' => "Le prénom ne peut pas dépasser {{ limit }} caractères."
                    ]),
                    new Assert\Regex([
                        'pattern' => "/^[a-zA-Z�?-ÿ\s'-]+$/",
                        'message' => "Le prénom ne peut contenir que des lettres, espaces, apostrophes et tirets."
                    ])
                ]
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Téléphone',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => '12345678'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => "Le numéro de téléphone est obligatoire."]),
                    new Assert\Regex([
                        'pattern' => "/^[0-9+\-\s()]+$/",
                        'message' => "Le numéro de téléphone n'est pas valide."
                    ]),
                    new Assert\Length([
                        'min' => 8,
                        'max' => 20,
                        'minMessage' => "Le numéro de téléphone doit contenir au moins {{ limit }} caractères.",
                        'maxMessage' => "Le numéro de téléphone ne peut pas dépasser {{ limit }} caractères."
                    ])
                ]
            ])
            ->add('dateNaissance', DateType::class, [
                'label' => 'Date de naissance',
                'widget' => 'single_text',
                'required' => false,
                'attr' => [
                    'class' => 'form-control'
                ],
                'years' => range(date('Y')-100, date('Y'))
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Adresse',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => '123 Rue de la Paix'
                ],
                'constraints' => [
                    new Assert\Length([
                        'max' => 100,
                        'maxMessage' => "L'adresse ne peut pas dépasser {{ limit }} caractères."
                    ])
                ]
            ])
            ->add('plainPassword', PasswordType::class, [
                'label' => 'Mot de passe',
                'mapped' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => '�?��?��?��?��?��?��?��?�'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => "Le mot de passe est obligatoire."]),
                    new Assert\Length([
                        'min' => 8,
                        'minMessage' => "Le mot de passe doit contenir au moins {{ limit }} caractères."
                    ])
                ]
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Créer Administrateur',
                'attr' => [
                    'class' => 'btn btn-primary'
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
