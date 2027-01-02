<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\Form;

use AppBundle\Association\Form\UserType;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Validation;

/**
 * Le type `email` du champ n'est contrôlé que par le navigateur : un POST forgé doit être
 * refusé par le serveur.
 */
#[AllowMockObjectsWithoutExpectations] // TypeTestCase mocke l'EventDispatcher en interne
class UserTypeTest extends TypeTestCase
{
    #[\Override]
    protected function getExtensions(): array
    {
        // TypeTestCase ne la charge pas, or l'option `constraints` en dépend.
        return [new ValidatorExtension(Validation::createValidator())];
    }

    #[Test]
    #[TestWith([''], 'vide')]
    #[TestWith(['invalide'], 'mal formé')]
    public function unEmailInvalideEstRefuse(string $email): void
    {
        $form = $this->factory->create(UserType::class);

        $form->submit(['email' => $email]);

        self::assertCount(1, $form->get('email')->getErrors());
    }

    #[Test]
    public function unEmailValideEstAccepte(): void
    {
        $form = $this->factory->create(UserType::class);

        $form->submit(['email' => 'membre@example.com']);

        self::assertCount(0, $form->get('email')->getErrors());
    }
}
