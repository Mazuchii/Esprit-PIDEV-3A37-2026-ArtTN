<?php

namespace App\Form;

use App\Entity\Produit;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ProduitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', null, [
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le nom est obligatoire.']),
                    new Assert\Length([
                        'min' => 2,
                        'max' => 30,
                        'minMessage' => 'Le nom doit contenir au moins {{ limit }} caractères.',
                        'maxMessage' => 'Le nom ne peut pas dépasser {{ limit }} caractères.'
                    ])
                ]
            ])
            ->add('prix', NumberType::class, [
                'label' => 'Prix (DT)',
                'html5' => true,
                'scale' => 2,
                'attr' => ['step' => '0.01'],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Le prix est obligatoire.']),
                    new Assert\PositiveOrZero(['message' => 'Le prix doit être positif ou nul.'])
                ]
            ])
            ->add('stock', IntegerType::class, [
                'label' => 'Stock',
                'attr' => [
                    'min' => 0,
                    'placeholder' => 'Quantite disponible',
                ],
                'constraints' => [
                    new Assert\NotNull(['message' => 'Le stock est obligatoire.']),
                    new Assert\PositiveOrZero(['message' => 'Le stock doit etre positif ou nul.']),
                ],
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'Catégorie',
                'placeholder' => 'Choisir une catégorie',
                'choices' => [
                    'Coffrets' => 'Coffrets',
                    'Livres' => 'Livres',
                    'Accessoires' => 'Accessoires',
                    'Décorations' => 'Decorations',
                    'Numérique' => 'Numerique',
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'La catégorie est obligatoire.']),
                ],
            ])
            ->add('isAvailable', CheckboxType::class, [
                'label' => 'Disponible',
                'required' => false,
            ])
            ->add('description', null, [

                'constraints' => [
                    new Assert\Length([
                        'max' => 1000,
                        'maxMessage' => 'La description ne peut pas dépasser {{ limit }} caractères.'
                    ])
                ]
            ])
            ->add('image', UrlType::class, [
                'label' => 'URL de l\'image du produit',
                'required' => false,
                'attr' => [
                    'placeholder' => 'https://exemple.com/image.jpg',
                ],
                'constraints' => [
                    new Assert\Length([
                        'max' => 255,
                        'maxMessage' => 'L\'URL de l\'image ne peut pas dépasser {{ limit }} caractères.',
                    ]),
                    new Assert\Url([
                        'message' => 'Veuillez saisir une URL valide pour l\'image.',
                    ]),
                ],
            ])
        ;

        // Normalize decimal separator (comma -> dot) for prix
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function(FormEvent $event) {
            $data = $event->getData();
            if (!is_array($data)) {
                return;
            }
            if (isset($data['prix']) && is_string($data['prix'])) {
                $data['prix'] = str_replace(',', '.', $data['prix']);
            }
            if (isset($data['image']) && is_string($data['image'])) {
                $data['image'] = trim($data['image']);
            }
            $event->setData($data);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
        ]);
    }
}
