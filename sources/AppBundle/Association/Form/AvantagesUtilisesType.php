<?php

declare(strict_types=1);

namespace AppBundle\Association\Form;

use AppBundle\Association\Entity\SponsoringAnnuel;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Utilisation de chaque avantage à suivre du sponsoring : une quantité pour un avantage compté,
 * une case « fait » pour les autres. Les avantages inclus d'office ou suivis par le profil public n'ont rien à saisir.
 *
 * @extends AbstractType<array<string, int|bool|null>>
 */
final class AvantagesUtilisesType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var SponsoringAnnuel $sponsoring */
        $sponsoring = $options['sponsoring'];

        foreach ($sponsoring->getAvantagesASaisir() as $avantage) {
            if (!$avantage->quantifiable) {
                $builder->add($avantage->code, CheckboxType::class, [
                    'label' => $avantage->libelle,
                    'required' => false,
                ]);

                continue;
            }

            $builder->add($avantage->code, IntegerType::class, [
                'label' => $avantage->libelle,
                'attr' => ['min' => 0, 'max' => $avantage->getQuantitePrevue()],
                'constraints' => [
                    new Assert\NotNull(),
                    new Assert\Range(min: 0, max: $avantage->getQuantitePrevue()),
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('sponsoring');
        $resolver->setAllowedTypes('sponsoring', SponsoringAnnuel::class);
    }
}
