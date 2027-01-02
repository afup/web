<?php

declare(strict_types=1);

namespace AppBundle\Mailchimp;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;

class SubscriberType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'attr' => ['placeholder' => 'Votre adresse email'],
                'label' => false,
                'constraints' => [
                    new NotBlank(),
                    new Email(),
                ],
            ])
            ->add('save', SubmitType::class, ['label' => "S'abonner"])
        ;
    }
}
