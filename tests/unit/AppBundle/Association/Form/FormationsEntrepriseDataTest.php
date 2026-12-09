<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\Form;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\TagFormation;
use AppBundle\Association\Form\FormationsEntrepriseData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validation;

final class FormationsEntrepriseDataTest extends TestCase
{
    /**
     * @param list<string> $tags
     * @param list<string> $erreurs
     */
    #[DataProvider('saisies')]
    public function testValidation(?string $url, array $tags, array $erreurs): void
    {
        $data = new FormationsEntrepriseData();
        $data->url = $url;
        $data->tags = array_map(static fn(string $libelle): TagFormation => new TagFormation($libelle), $tags);

        $violations = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator()->validate($data);

        self::assertSame($erreurs, array_map(
            static fn(ConstraintViolationInterface $violation): string => $violation->getPropertyPath() . ' : ' . $violation->getMessage(),
            iterator_to_array($violations),
        ));
    }

    /**
     * @return iterable<string, array{?string, list<string>, list<string>}>
     */
    public static function saisies(): iterable
    {
        yield 'rien : pas de formations' => [null, [], []];
        yield 'URL et domaines' => ['https://example.com/formations', ['A', 'B'], []];
        yield 'URL sans domaine' => ['https://example.com/formations', [], ['tags : Choisissez au moins un domaine de formation.']];
        yield 'domaines sans URL' => [null, ['A'], ['url : Indiquez l\'URL de votre page formations.']];
    }

    public function testApplyTo(): void
    {
        $entreprise = new CompanyMember();
        $tag = new TagFormation('Sécurité');
        $data = new FormationsEntrepriseData();
        $data->url = ' https://example.com/formations ';
        $data->tags = [$tag];

        $data->applyTo($entreprise);

        self::assertSame('https://example.com/formations', $entreprise->formationsUrl);
        self::assertSame([$tag], $entreprise->getTagsFormation());
        self::assertTrue($entreprise->proposeDesFormations());
        $data->url = '';
        $data->tags = [];
        $data->applyTo($entreprise);

        self::assertNull($entreprise->formationsUrl);
        self::assertFalse($entreprise->proposeDesFormations());
    }
}
