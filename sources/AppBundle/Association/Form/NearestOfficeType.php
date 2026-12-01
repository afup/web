<?php

declare(strict_types=1);

namespace AppBundle\Association\Form;

use AppBundle\Association\Model\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Choix rapide de l'antenne la plus proche, proposé depuis l'accueil de l'espace membre.
 *
 * @extends AbstractType<User>
 */
final class NearestOfficeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('nearestOffice', NearestOfficeChoiceType::class, [
            'label' => 'Mon antenne la plus proche',
            'constraints' => [
                new NotBlank(message: 'Veuillez choisir une antenne.'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
