<?php

declare(strict_types=1);

namespace AppBundle\Recaptcha;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Case à cocher reCAPTCHA v2. Le widget Google poste le jeton dans `g-recaptcha-response`,
 * hors du formulaire Symfony : le champ n'est donc pas mappé et sa valeur n'est pas lue,
 * c'est IsValidRecaptcha qui va chercher le jeton dans la requête.
 *
 * @extends AbstractType<string|null>
 */
class RecaptchaType extends AbstractType
{
    public function __construct(
        #[Autowire('%env(RECAPTCHA_PUBLIC_KEY)%')]
        private readonly string $publicKey,
        #[Autowire('%app.recaptcha.enabled%')]
        private readonly bool $enabled,
    ) {}

    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['recaptcha_enabled'] = $this->enabled;
        $view->vars['recaptcha_public_key'] = $this->publicKey;
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'mapped' => false,
            'constraints' => [new IsValidRecaptcha()],
        ]);
    }

    #[\Override]
    public function getParent(): string
    {
        return TextType::class;
    }
}
