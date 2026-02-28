<?php

namespace App\Form;

use App\Entity\OfferJob;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OfferJobType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', null, ['label' => 'Titre du poste'])
            ->add('description', null, ['label' => 'Description détaillée'])
            ->add('salaire', null, ['label' => 'Salaire proposé'])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OfferJob::class,
        ]);
    }
}
