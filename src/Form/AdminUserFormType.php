<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class AdminUserFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Full name',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Full name'],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le full name est obligatoire.']),
                    new Assert\Length([
                        'min' => 2,
                        'max' => 100,
                        'minMessage' => 'Le full name doit contenir au moins {{ limit }} caracteres.',
                        'maxMessage' => 'Le full name ne peut pas depasser {{ limit }} caracteres.',
                    ]),
                ],
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Username',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Username'],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le username est obligatoire.']),
                    new Assert\Length([
                        'min' => 2,
                        'max' => 50,
                        'minMessage' => 'Le username doit contenir au moins {{ limit }} caracteres.',
                        'maxMessage' => 'Le username ne peut pas depasser {{ limit }} caracteres.',
                    ]),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'attr' => ['class' => 'form-control', 'placeholder' => 'admin@example.com'],
                'constraints' => [
                    new Assert\NotBlank(['message' => "L'email est obligatoire."]),
                    new Assert\Email(['message' => "L'email '{{ value }}' n'est pas valide."]),
                    new Assert\Length([
                        'max' => 100,
                        'maxMessage' => "L'email ne peut pas depasser {{ limit }} caracteres.",
                    ]),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'Les mots de passe ne correspondent pas.',
                'first_options' => [
                    'label' => 'Password',
                    'attr' => ['class' => 'form-control', 'autocomplete' => 'new-password', 'placeholder' => 'Password'],
                ],
                'second_options' => [
                    'label' => 'Verification password',
                    'attr' => ['class' => 'form-control', 'autocomplete' => 'new-password', 'placeholder' => 'Verification password'],
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le mot de passe est obligatoire.']),
                    new Assert\Length([
                        'min' => 8,
                        'minMessage' => 'Le mot de passe doit contenir au moins {{ limit }} caracteres.',
                    ]),
                ],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Creer Administrateur',
                'attr' => ['class' => 'btn btn-primary'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
