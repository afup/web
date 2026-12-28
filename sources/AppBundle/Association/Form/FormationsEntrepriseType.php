<?php

declare(strict_types=1);

namespace AppBundle\Association\Form;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\Repository\TagFormationRepository;
use AppBundle\Association\Entity\TagFormation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Configuration des formations d'une entreprise, dans l'espace membre comme dans le back-office.
 *
 * @extends AbstractType<FormationsEntrepriseData>
 */
final class FormationsEntrepriseType extends AbstractType
{
    public function __construct(private readonly TagFormationRepository $tagFormationRepository) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('url', UrlType::class, [
                'label' => 'URL de votre page formations',
                'required' => false,
                'default_protocol' => null,
                'help' => 'Adresse en https:// de la page qui présente vos formations. Pour mesurer les visites venant de l\'AFUP, vous pouvez y ajouter vos paramètres de suivi, par exemple ?utm_source=afup',
                'attr' => ['placeholder' => 'https://'],
            ])
            ->add('tags', ChoiceType::class, [
                'label' => 'Domaines de formation',
                'choices' => $this->tagFormationRepository->findAllOrdered(),
                'choice_value' => static fn(?TagFormation $tag): ?string => $tag?->slug,
                // Identifiants stables des cases à cocher (formations_entreprise_tags_<slug>).
                'choice_name' => static fn(TagFormation $tag): string => str_replace('-', '_', $tag->slug),
                'choice_label' => static fn(TagFormation $tag): string => $tag->libelle,
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'help' => sprintf('%d domaines au maximum.', CompanyMember::MAX_TAGS_FORMATION),
            ])
            ->add('submit', SubmitType::class, ['label' => 'Enregistrer']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => FormationsEntrepriseData::class]);
    }
}
