<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Regex;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'required' => false,
                'constraints' => [
                    new Length([
                        'min' => 2,
                        'max' => 100,
                        'minMessage' => 'Le nom doit contenir au minimum 2 caractères.',
                        'maxMessage' => 'Le nom ne peut pas dépasser 100 caractères.'
                    ]),
                    new Regex([
                        'pattern' => '/^[a-zA-Z�?-ÿ\s\'-]+$/',
                        'message' => 'Le nom ne peut contenir que des lettres, espaces, apostrophes et tirets.'
                    ])
                ]
            ])
            ->add('surname', TextType::class, [
                'label' => 'Prénom',
                'required' => false,
                'constraints' => [
                    new Length([
                        'min' => 2,
                        'max' => 100,
                        'minMessage' => 'Le prénom doit contenir au minimum 2 caractères.',
                        'maxMessage' => 'Le prénom ne peut pas dépasser 100 caractères.'
                    ]),
                    new Regex([
                        'pattern' => '/^[a-zA-Z�?-ÿ\s\'-]+$/',
                        'message' => 'Le prénom ne peut contenir que des lettres, espaces, apostrophes et tirets.'
                    ])
                ]
            ])
            ->add('mail', EmailType::class, [
                'label' => 'Adresse email',
                'required' => false,
                'constraints' => [
                    new Email([
                        'message' => 'L\'adresse email "{{ value }}" n\'est pas valide.'
                    ])
                ]
            ])
            ->add('tel', TextType::class, [
                'label' => 'Numéro de téléphone',
                'required' => false,
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[0-9+\-\s()]+$/',
                        'message' => 'Le numéro de téléphone n\'est pas valide.'
                    ]),
                    new Length([
                        'min' => 8,
                        'max' => 20,
                        'minMessage' => 'Le numéro doit contenir au minimum 8 caractères.',
                        'maxMessage' => 'Le numéro ne peut pas dépasser 20 caractères.'
                    ])
                ]
            ])
            ->add('nbPlaces', IntegerType::class, [
                'label' => 'Nombre de places',
                'constraints' => [
                    new NotBlank(['message' => 'Indiquez le nombre de places.']),
                    new Positive(['message' => 'Le nombre doit être supérieur à 0.']),
                    new Range([
                        'min' => 1,
                        'max' => 500,
                        'notInRangeMessage' => 'Le nombre de places doit être entre 1 et 500.'
                    ])
                ]
            ])
            ->add('informations', TextareaType::class, [
                'required' => false,
                'label' => 'Notes particulières',
                'constraints' => [
                    new Length([
                        'max' => 1000,
                        'maxMessage' => 'Les informations ne peuvent pas dépasser 1000 caractères.'
                    ])
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
            'places_max' => null,
        ]);
    }
}