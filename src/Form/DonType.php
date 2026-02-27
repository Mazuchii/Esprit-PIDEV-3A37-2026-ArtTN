<?php

namespace App\Form;

use App\Entity\Don;
use App\Entity\Evenement;
use App\Entity\Pack;
use App\Entity\Sponsor;
use App\Repository\PackRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DonType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('montant', NumberType::class, ['scale' => 2])
            ->add('dateDon', null, [
                'widget' => 'single_text',
            ])
            ->add('evenement', EntityType::class, [
                'class' => Evenement::class,
                'choice_label' => 'titre',
                'placeholder' => 'Selectionnez un evenement',
                'required' => true,
            ])
            ->add('objet_sponsoring')
            ->add('sponsor', EntityType::class, [
                'class' => Sponsor::class,
                'choice_label' => 'nom',
                'required' => true,
            ])
        ;

        if ($options['allow_pack_selection']) {
            $builder->add('pack', EntityType::class, [
                'class' => Pack::class,
                'query_builder' => function (PackRepository $packRepository) use ($options) {
                    $qb = $packRepository->createQueryBuilder('p')->orderBy('p.montant', 'ASC');
                    if ($options['evenement'] instanceof Evenement) {
                        $qb->andWhere('p.evenement = :evenement')
                            ->setParameter('evenement', $options['evenement']);
                    }

                    return $qb;
                },
                'choice_label' => static fn (Pack $pack): string => sprintf(
                    '%s - %.2f TND',
                    (string) $pack->getNom(),
                    (float) $pack->getMontant()
                ),
                'placeholder' => 'Don libre (sans pack)',
                'required' => false,
            ]);
        }

        $builder
            ->setAttribute('novalidate', 'novalidate')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Don::class,
            'allow_pack_selection' => true,
            'evenement' => null,
        ]);

        $resolver->setAllowedTypes('allow_pack_selection', 'bool');
        $resolver->setAllowedTypes('evenement', ['null', Evenement::class]);
    }
}

