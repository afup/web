<?php

declare(strict_types=1);

namespace AppBundle\Rgpd\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\EqualTo;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends AbstractType<array{dateDemande: ?\DateTimeImmutable, emailConfirmation: ?string}>
 */
final class EffacementCompteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateDemande', DateType::class, [
                'label' => 'Date de la demande',
                'help' => 'Date à laquelle la personne a demandé l\'effacement de ses données.',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'constraints' => [
                    new NotBlank(),
                    new LessThanOrEqual('today', message: 'La date de la demande ne peut pas être dans le futur.'),
                ],
            ])
            ->add('emailConfirmation', TextType::class, [
                'label' => 'Email du compte',
                'help' => 'Ressaisissez l\'email du compte pour confirmer l\'effacement.',
                'attr' => ['autocomplete' => 'off'],
                'constraints' => [
                    // EqualTo ignore les valeurs nulles
                    new NotBlank(),
                    new EqualTo($options['email_attendu'], message: 'L\'email saisi n\'est pas celui du compte.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('email_attendu');
        $resolver->setAllowedTypes('email_attendu', 'string');
    }
}
