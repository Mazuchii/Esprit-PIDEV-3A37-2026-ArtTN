<?php

namespace App\Form;

use App\Entity\Pack;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class PackType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom du Pack',
                'required' => false,
                'attr' => [
                    'autocomplete' => 'off',
                ],
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le nom du pack est requis.',
                    ]),
                    new Assert\Length([
                        'min' => 2,
                        'minMessage' => 'Le nom du pack doit contenir au moins {{ limit }} caracteres.',
                        'max' => 50,
                        'maxMessage' => 'Le nom du pack ne doit pas depasser {{ limit }} caracteres.',
                    ]),
                ],
            ])
            ->add('montant', NumberType::class, [
                'label' => 'Montant (DT)',
                'required' => false,
                'scale' => 1,
                'attr' => [
                    'placeholder' => 'Ex: 5000.0',
                    'min' => '0',
                    'step' => '0.1',
                ],
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le montant du pack est requis.',
                    ]),
                    new Assert\Positive([
                        'message' => 'Le montant du pack doit etre positif.',
                    ]),
                    new Assert\LessThanOrEqual([
                        'value' => 1000000,
                        'message' => 'Le montant du pack est trop eleve.',
                    ]),
                ],
            ])
            ->add('avantages', TextareaType::class, [
                'label' => 'Avantages inclus',
                'required' => false,
                'attr' => [
                    'rows' => 6,
                    'placeholder' => 'Detaillez les benefices (ex: Logo sur affiche, stands, acces VIP...)',
                ],
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Les avantages du pack sont requis.',
                    ]),
                    new Assert\Length([
                        'min' => 10,
                        'minMessage' => 'Les avantages doivent contenir au moins {{ limit }} caracteres.',
                        'max' => 2000,
                        'maxMessage' => 'Les avantages ne doivent pas depasser {{ limit }} caracteres.',
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Pack::class,
        ]);
    }
}
