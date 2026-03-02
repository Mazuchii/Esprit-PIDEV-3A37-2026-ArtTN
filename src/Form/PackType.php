<?php

namespace App\Form;

use App\Entity\Pack;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class PackType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', ChoiceType::class, [
                'label' => 'Nom du pack',
                'placeholder' => 'Selectionnez un niveau',
                'required' => false,
                'invalid_message' => 'Valeur de pack invalide.',
                'choices' => [
                    'Bronze' => 'Bronze',
                    'Argent' => 'Argent',
                    'Or' => 'Or',
                ],
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Le nom du pack est requis.',
                    ]),
                    new Assert\Choice([
                        'choices' => ['Bronze', 'Argent', 'Or'],
                        'message' => 'Le nom du pack doit etre Bronze, Argent ou Or.',
                    ]),
                ],
            ])
            ->add('montant', MoneyType::class, [
                'label' => 'Montant',
                'currency' => 'TND',
                'required' => false,
                'attr' => [
                    'placeholder' => '500',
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
                'label' => 'Avantages',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'placeholder' => "Logo sur affiche\n5 invitations VIP",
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
