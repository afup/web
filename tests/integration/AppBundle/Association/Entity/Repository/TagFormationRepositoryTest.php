<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Association\Entity\Repository;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\Repository\TagFormationRepository;
use AppBundle\Association\Entity\TagFormation;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

final class TagFormationRepositoryTest extends IntegrationTestCase
{
    public function testTheMigrationCreatesTheInitialTags(): void
    {
        $tags = self::getContainer()->get(TagFormationRepository::class)->findAllOrdered();

        self::assertCount(11, $tags);
        self::assertSame('Architecture & conception', $tags[0]->libelle);
        self::assertSame('architecture-conception', $tags[0]->slug);
    }

    public function testDeletingATagRemovesItFromTheCompanies(): void
    {
        $connection = self::getContainer()->get(Connection::class);
        $repository = self::getContainer()->get(TagFormationRepository::class);
        $supprime = new TagFormation('Tag supprimé');
        $garde = new TagFormation('Tag gardé');
        $repository->save($supprime);
        $repository->save($garde);
        foreach ([10, 11] as $entrepriseId) {
            $connection->insert('afup_personnes_morales', ['id' => $entrepriseId, 'raison_sociale' => 'Société ' . $entrepriseId, 'adresse' => '']);
            $connection->insert('afup_personne_morale_tag_formation', ['id_personne_morale' => $entrepriseId, 'id_tag_formation' => $supprime->id]);
        }
        $connection->insert('afup_personne_morale_tag_formation', ['id_personne_morale' => 10, 'id_tag_formation' => $garde->id]);

        self::assertSame(2, $repository->countEntreprises($supprime));
        self::assertSame(1, $repository->countEntreprises($garde));
        // La société 11 n'a pas d'autre domaine : elle n'en aura plus aucun.
        self::assertSame(
            ['Société 11'],
            array_map(static fn(CompanyMember $c): string => $c->companyName, $repository->findEntreprisesSansAutreDomaine($supprime)),
        );
        self::assertSame([], $repository->findEntreprisesSansAutreDomaine($garde));

        $repository->delete($supprime);
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        self::assertSame([$garde->id => 1], $repository->countEntreprisesParTag());
        $entreprise = self::getContainer()->get(EntityManagerInterface::class)->find(CompanyMember::class, 10);
        self::assertInstanceOf(CompanyMember::class, $entreprise);
        self::assertSame(['Tag gardé'], array_map(static fn(TagFormation $tag): string => $tag->libelle, $entreprise->getTagsFormation()));
    }

    public function testExisteDeja(): void
    {
        $repository = self::getContainer()->get(TagFormationRepository::class);
        $securite = $repository->findOneBy(['slug' => 'securite']);
        self::assertInstanceOf(TagFormation::class, $securite);

        self::assertTrue($repository->existeDeja('Sécurité'));
        // Même slug qu'un tag existant.
        self::assertTrue($repository->existeDeja('Securite'));
        self::assertFalse($repository->existeDeja('Accessibilité'));
        // Renommer un tag sans changer son libellé, ou vers un slug déjà pris : le slug du tag renommé ne change pas.
        self::assertFalse($repository->existeDeja('Sécurité', $securite));
        self::assertFalse($repository->existeDeja('Langage-PHP', $securite));
        self::assertTrue($repository->existeDeja('Langage PHP', $securite));
    }
}
