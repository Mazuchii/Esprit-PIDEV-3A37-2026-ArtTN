<?php

namespace App\Form;

use App\Entity\Sponsor;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class SponsorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', null, ['required' => false])
            ->add('description', TextareaType::class, ['required' => false])
            ->add('type', null, ['required' => false])
            ->add('logo_url', UrlType::class, [
                'required' => false,
                'constraints' => [
                    new Assert\Url(['message' => "Veuillez fournir une URL valide pour le logo."]),
                    new Assert\Regex([
                        'pattern' => '/^https?:\/\/.+/i',
                        'message' => "L'URL du logo doit commencer par http:// ou https://",
                    ]),
                ],
            ])
            ->add('email', EmailType::class, ['required' => false])
            ->add('telephone', TelType::class, [
                'required' => false,
                'constraints' => [
                    new Assert\Regex([
                        'pattern' => '/^[\d\s\-\+\(\)]{8,}$/',
                        'message' => "Le numéro de téléphone doit contenir au minimum 8 chiffres.",
                    ]),
                ],
            ])
            ->add('site_web', UrlType::class, [
                'required' => false,
                'constraints' => [
                    new Assert\Url(['message' => "Veuillez saisir une URL valide pour le site web."]),
                    new Assert\Regex([
                        'pattern' => '/^https?:\/\/.+/i',
                        'message' => "L'URL du site web doit commencer par http:// ou https://",
                    ]),
                ],
            ])
            ->add('adresse', null, ['required' => false])
            ->add('date_creation', null, [
                'widget' => 'single_text',
                'required' => true,
            ])
            ->add('status', null, ['required' => false])
            ->setAttribute('novalidate', 'novalidate')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Sponsor::class,
        ]);
    }
}
