<?php

declare(strict_types=1);

namespace AppBundle\Tests\Association\Form;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\TagFormation;
use AppBundle\Association\Form\FormationsEntrepriseData;
use PHPUnit\Framework\TestCase;

final class FormationsEntrepriseDataTest extends TestCase
{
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
