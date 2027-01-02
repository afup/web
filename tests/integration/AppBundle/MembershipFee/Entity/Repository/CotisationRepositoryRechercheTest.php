<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\MembershipFee\Entity\Repository;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Association\MemberType;
use AppBundle\MembershipFee\Entity\Repository\CotisationRepository;
use Doctrine\DBAL\Connection;

final class CotisationRepositoryRechercheTest extends IntegrationTestCase
{
    private const int ID_MEMBRE = 4201;
    private const int ID_MEMBRE_SUPPRIME = 4299;

    private CotisationRepository $repository;
    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = self::getContainer()->get(CotisationRepository::class);
        $this->connection = self::getContainer()->get(Connection::class);

        $this->connection->insert('afup_personnes_physiques', [
            'id' => self::ID_MEMBRE,
            'login' => 'login-cherche',
            'mot_de_passe' => '',
            'nom' => 'NomCherche',
            'prenom' => 'PrenomCherche',
            'email' => 'membre@recherche.example',
            'adresse' => '',
            'roles' => '[]',
        ]);
    }

    public function testSearchMemberSubscriptionsParcourtLeMembreEtSaCotisation(): void
    {
        $id = $this->insertCotisation(self::ID_MEMBRE, [
            'informations_reglement' => 'VIREMENT-123',
            'numero_facture' => 'COTIS-2020-7',
            'commentaires' => 'Commentaire cherché',
        ]);

        $recherches = [
            'informations de règlement' => 'VIREMENT-1',
            'numéro de facture' => 'COTIS-2020',
            'commentaires' => 'cherché',
            'login' => 'login-cher',
            'email' => '@recherche.example',
            'nom' => 'NomCher',
            'prénom' => 'PrenomCher',
            'caractère joker' => 'VIR%123',
        ];
        foreach ($recherches as $champ => $recherche) {
            self::assertSame([$id], $this->searchIds($recherche), $champ);
        }

        self::assertSame([], $this->searchIds('introuvable'));
    }

    public function testSearchMemberSubscriptionsRenvoieLaCotisationEtLeMembre(): void
    {
        $id = $this->insertCotisation(self::ID_MEMBRE, ['informations_reglement' => 'VIREMENT-123', 'commentaires' => 'Merci']);

        $resultats = $this->repository->searchMemberSubscriptions('VIREMENT-123');

        self::assertCount(1, $resultats);
        $resultat = $resultats[0];
        self::assertSame($id, $resultat->cotisation->id);
        self::assertSame(MemberType::MemberPhysical, $resultat->cotisation->typePersonne);
        self::assertSame(self::ID_MEMBRE, $resultat->cotisation->idPersonne);
        self::assertSame(50.0, $resultat->cotisation->montant);
        self::assertSame(1577876400, $resultat->cotisation->dateDebut?->getTimestamp());
        self::assertSame(1609412400, $resultat->cotisation->dateFin?->getTimestamp());
        self::assertSame('VIREMENT-123', $resultat->cotisation->informationsReglement);
        self::assertSame('Merci', $resultat->cotisation->commentaires);
        self::assertSame('NomCherche', $resultat->nom);
        self::assertSame('PrenomCherche', $resultat->prenom);
        self::assertSame('membre@recherche.example', $resultat->email);
        self::assertSame('login-cherche', $resultat->login);
    }

    public function testSearchMemberSubscriptionsRenvoieToutesLesCotisationsDuMembre(): void
    {
        $premiere = $this->insertCotisation(self::ID_MEMBRE);
        $seconde = $this->insertCotisation(self::ID_MEMBRE);

        self::assertEqualsCanonicalizing([$premiere, $seconde], $this->searchIds('login-cherche'));
    }

    public function testSearchMemberSubscriptionsRetrouveLaCotisationDUnMembreSupprime(): void
    {
        $id = $this->insertCotisation(self::ID_MEMBRE_SUPPRIME, ['informations_reglement' => 'CHEQUE-9']);

        $resultats = $this->repository->searchMemberSubscriptions('CHEQUE-9');

        self::assertCount(1, $resultats);
        self::assertSame($id, $resultats[0]->cotisation->id);
        self::assertNull($resultats[0]->nom);
        self::assertNull($resultats[0]->login);
    }

    public function testSearchMemberSubscriptionsIgnoreLesPersonnesMorales(): void
    {
        $this->insertCotisation(self::ID_MEMBRE, [
            'type_personne' => MemberType::MemberCompany->value,
            'informations_reglement' => 'VIREMENT-123',
        ]);

        self::assertSame([], $this->searchIds('VIREMENT-123'));
        self::assertSame([], $this->searchIds('login-cherche'));
    }

    /**
     * @return list<int>
     */
    private function searchIds(string $recherche): array
    {
        $ids = [];
        foreach ($this->repository->searchMemberSubscriptions($recherche) as $resultat) {
            $ids[] = $resultat->cotisation->id;
        }

        return $ids;
    }

    /**
     * @param array<string, int|string> $valeurs
     */
    private function insertCotisation(int $idPersonne, array $valeurs = []): int
    {
        $this->connection->insert('afup_cotisations', $valeurs + [
            'type_personne' => MemberType::MemberPhysical->value,
            'id_personne' => $idPersonne,
            'montant' => 50.0,
            'date_debut' => 1577876400,
            'date_fin' => 1609412400,
            'numero_facture' => '',
        ]);

        return (int) $this->connection->lastInsertId();
    }
}
