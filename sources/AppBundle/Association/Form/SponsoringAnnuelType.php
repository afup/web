<?php

declare(strict_types=1);

namespace AppBundle\Association\Form;

use AppBundle\Association\Enum\NiveauSponsoring;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<SponsoringAnnuelData>
 */
final class SponsoringAnnuelType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('niveau', EnumType::class, [
                'class' => NiveauSponsoring::class,
                'label' => 'Niveau',
                'placeholder' => '',
                'choice_label' => static fn(NiveauSponsoring $niveau): string => $niveau->label(),
            ])
            ->add('dateDebut', DateType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('dateFin', DateType::class, [
                'label' => 'Date de fin (incluse)',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => SponsoringAnnuelData::class]);
    }
}
