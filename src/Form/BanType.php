<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Entity\Ban;

class BanType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bannedUntil', DateTimeType::class, [
                'label' => 'Fin du bannissement',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('reason', TextareaType::class, [
                'label' => 'Raison du bannissement',
                'attr' => ['class' => 'form-control', 'rows' => 3]
            ])
            ->add('ban', SubmitType::class, [
                'label' => 'Bannir cet utilisateur',
                'attr' => ['class' => 'btn btn-danger']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Ban::class,
        ]);
    }
}