<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Rgpd;

use Afup\Tests\Support\Indexation\FakeTalksRunner;
use Afup\Tests\Support\IntegrationTestCase;
use Afup\Tests\Support\Mailchimp\FakeMailchimpClient;
use AppBundle\Accounting\Invoices\InvoiceGenerator;
use AppBundle\AssembleeGenerale\Entity\Repository\PresenceRepository;
use AppBundle\AssembleeGenerale\Entity\Repository\VoteRepository;
use AppBundle\Association\MemberType;
use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\Association\Model\User;
use AppBundle\Event\Entity\Repository\InscriptionRepository;
use AppBundle\Indexation\Talks\Runner;
use AppBundle\MembershipFee\Entity\Cotisation;
use AppBundle\MembershipFee\Entity\Repository\CotisationRepository;
use AppBundle\MembershipFee\MembershipFeeInvoicePdfGenerator;
use AppBundle\MembershipFee\OnlinePaymentHandler;
use AppBundle\Rgpd\AssembleesAVenir;
use AppBundle\Rgpd\EffacementCompte;
use AppBundle\Rgpd\Entity\Effacement;
use AppBundle\Rgpd\Entity\Repository\EffacementRepository;
use AppBundle\Rgpd\FicheConferencier;
use AppBundle\Rgpd\PurgeFactures;
use AppBundle\Rgpd\RechercheBilletsEtConferences;
use AppBundle\Security\LegacyHasher;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class EffacementCompteTest extends IntegrationTestCase
{
    private const int ID = 5;
    private const int ID_AUTRE = 6;
    private const int ID_ADMIN = 1;
    private const string EMAIL = 'Paul_Martin@example.com';
    private const string EMAIL_SLACK = 'paul.slack@example.com';
    private const int DATE_AG = 1700000000;

    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = self::getContainer()->get(EntityManagerInterface::class)->getConnection();

        $this->insererPersonne(self::ID, [
            'login' => 'pmartin',
            'nom' => 'Martin',
            'prenom' => 'Paul',
            'email' => self::EMAIL,
            'slack_alternate_email' => self::EMAIL_SLACK,
            'mot_de_passe' => md5('secret'),
            'roles' => '["ROLE_MEMBRES_WRITER"]',
            'adresse' => '1 rue du Test',
            'code_postal' => '69001',
            'ville' => 'LYON',
            'telephone_fixe' => '0102030405',
            'telephone_portable' => '0602030405',
            'civilite' => 'M.',
            'genre' => 'homme',
            'compte_svn' => 'pmartin-svn',
            'nearest_office' => 'lyon',
            'needs_up_to_date_membership' => 1,
            'slack_invite_status' => 1,
            'last_login' => '2026-01-01 10:00:00',
            'date_relance' => 1700000000,
            'etat' => 1,
        ]);
        $this->insererPersonne(self::ID_AUTRE, [
            'login' => 'autre',
            'nom' => 'Martinez',
            'prenom' => 'Paul',
            'email' => 'autre@example.com',
            'roles' => '[]',
            'adresse' => '',
            'etat' => 1,
        ]);
    }

    public function testLeCompteEstAnonymise(): void
    {
        $this->effacer();

        $compte = $this->ligne('afup_personnes_physiques', self::ID);

        self::assertSame('Compte', $compte['prenom']);
        self::assertSame('supprimé', $compte['nom']);
        self::assertMatchesRegularExpression('/^supprime-[0-9a-f]{20}$/', (string) $compte['login']);
        self::assertSame($compte['login'] . '@example.invalid', $compte['email']);
        self::assertSame('!', $compte['mot_de_passe']);
        self::assertFalse(new LegacyHasher()->verify('!', 'secret'));
        self::assertSame('[]', $compte['roles']);
        self::assertSame('FR', $compte['id_pays']);
        self::assertNotNull($compte['supprime_le']);
        foreach (['adresse', 'code_postal', 'ville', 'civilite'] as $colonne) {
            self::assertSame('', $compte[$colonne], $colonne);
        }
        foreach (['genre', 'telephone_fixe', 'telephone_portable', 'compte_svn', 'nearest_office', 'slack_alternate_email', 'last_login', 'date_relance'] as $colonne) {
            self::assertNull($compte[$colonne], $colonne);
        }
        foreach (['etat', 'id_personne_morale', 'slack_invite_status', 'needs_up_to_date_membership'] as $colonne) {
            self::assertEquals(0, $compte[$colonne], $colonne);
        }

        // Aucune colonne, connue ou à venir, ne garde une donnée d'origine
        self::assertStringNotContainsStringIgnoringCase('martin', implode('|', $compte));

        self::assertSame('Martinez', $this->ligne('afup_personnes_physiques', self::ID_AUTRE)['nom']);
    }

    public function testLesDonneesLieesSontTraitees(): void
    {
        $this->connection->insert('afup_badge', ['id' => 1, 'label' => 'Badge', 'url' => 'badge.png']);

        foreach ([self::ID, self::ID_AUTRE] as $id) {
            $email = $id === self::ID ? strtoupper(self::EMAIL) : 'autre@example.com';

            $this->connection->insert('afup_personnes_physiques_badge', ['afup_personne_physique_id' => $id, 'badge_id' => 1, 'issued_at' => '2026-01-01']);
            $this->connection->insert('afup_password_reset_tokens', ['user_id' => $id, 'token_hash' => 'hash' . $id, 'created_at' => '2026-01-01', 'expires_at' => '2026-01-02']);
            $this->connection->insert('afup_techletter_subscriptions', ['user_id' => $id, 'subscription_date' => '2026-01-01']);
            // user_type 1 : relance d'une personne morale
            $this->connection->insert('afup_subscription_reminder_log', ['user_id' => $id, 'user_type' => 1, 'email' => $email, 'reminder_key' => 'cle', 'reminder_date' => '2026-01-01', 'mail_sent' => 1]);
            $this->connection->insert('afup_techletter_unsubscriptions', ['email' => $email, 'unsubscription_date' => '2026-01-01']);
            $this->connection->insert('afup_personnes_morales_invitations', ['company_id' => 1, 'email' => $email, 'token' => 't', 'manager' => 0, 'submitted_on' => '2026-01-01', 'status' => 0]);
            $this->connection->insert('afup_planete_flux', ['id' => $id, 'nom' => 'Blog', 'url' => 'https://example.com', 'feed' => 'https://example.com/rss', 'etat' => 1, 'id_personne_physique' => $id]);
            $this->connection->insert('afup_planete_billet', ['afup_planete_flux_id' => $id, 'clef' => 'a' . $id, 'titre' => 'Article', 'auteur' => 'Auteur ' . $id, 'etat' => 1]);
            $this->connection->insert('afup_planete_billet', ['afup_planete_flux_id' => $id, 'clef' => 'b' . $id, 'titre' => 'Article', 'auteur' => 'Auteur ' . $id, 'etat' => 0]);
            $this->connection->insert('afup_oeuvres', ['categorie' => 'c', 'id_personne_physique' => $id]);
            $this->connection->insert('afup_tags', ['source' => 's', 'id_source' => $id, 'tag' => 't', 'id_personne_physique' => $id]);
            $this->connection->insert('afup_forum_sessions_commentaires', ['commentaire' => 'c', 'id_personne_physique' => $id]);
        }
        $this->connection->insert('afup_techletter_unsubscriptions', ['email' => self::EMAIL_SLACK, 'unsubscription_date' => '2026-01-01']);

        $effacement = $this->effacer();

        $suppressions = [
            'afup_personnes_physiques_badge' => 1,
            'afup_password_reset_tokens' => 1,
            'afup_techletter_subscriptions' => 1,
            'afup_subscription_reminder_log' => 1,
            'afup_techletter_unsubscriptions' => 2,
            'afup_personnes_morales_invitations' => 1,
        ];
        foreach ($suppressions as $table => $nombre) {
            self::assertSame($nombre, $effacement->bilan['lignes'][$table], $table);
            self::assertSame(1, $this->compter($table), $table . ' : seule la ligne de l\'autre personne reste');
        }
        self::assertSame(1, $effacement->bilan['lignes']['afup_planete_flux']);
        self::assertSame([(string) self::ID_AUTRE], array_map(strval(...), $this->connection->fetchFirstColumn('SELECT id FROM afup_planete_flux')));
        self::assertSame(2, $effacement->bilan['lignes']['afup_planete_billet']);
        self::assertSame(['Auteur ' . self::ID_AUTRE], $this->connection->fetchFirstColumn('SELECT DISTINCT auteur FROM afup_planete_billet'));

        foreach (['afup_oeuvres', 'afup_tags', 'afup_forum_sessions_commentaires'] as $table) {
            self::assertSame(1, $effacement->bilan['lignes'][$table], $table);
            self::assertSame(2, $this->compter($table), $table);
            self::assertSame(1, $this->compter($table, 'id_personne_physique IS NULL'), $table);
            self::assertSame(1, $this->compter($table, 'id_personne_physique = ' . self::ID_AUTRE), $table);
        }
    }

    public function testLesFacturesGardentLeurDestinataire(): void
    {
        $this->insererCotisation(1, self::ID, 0);
        $this->insererCotisation(2, self::ID, 0);
        // Personne morale de même identifiant, et autre personne physique
        $this->insererCotisation(3, self::ID, 1);
        $this->insererCotisation(4, self::ID_AUTRE, 0);
        $attendu = self::getContainer()->get(InvoiceGenerator::class)->getInvoiceData($this->user());

        $effacement = $this->effacer();

        self::assertSame(2, $effacement->bilan['lignes']['afup_cotisations']);
        foreach ([1, 2] as $id) {
            $cotisation = $this->cotisation($id);
            self::assertEquals((array) $attendu, $cotisation->destinataireFacture);
            self::assertSame('Paul Martin', $cotisation->destinataireFacture['recipient'] ?? null);
            self::assertNull($cotisation->commentaires);
            self::assertNull($cotisation->token);
            self::assertSame('VIR-1', $cotisation->informationsReglement);
        }
        foreach ([3, 4] as $id) {
            $cotisation = $this->cotisation($id);
            self::assertNull($cotisation->destinataireFacture);
            self::assertSame('Commentaire', $cotisation->commentaires);
            self::assertSame('jeton', $cotisation->token);
        }

        $fichier = (string) tempnam(sys_get_temp_dir(), 'facture');
        try {
            self::assertSame('COTIS-2026-1', self::getContainer()->get(MembershipFeeInvoicePdfGenerator::class)->genererFacture(1, $fichier));
            self::assertStringStartsWith('%PDF', (string) file_get_contents($fichier));
        } finally {
            unlink($fichier);
        }
    }

    public function testLesResultatsDAssembleeGeneraleNeChangentPas(): void
    {
        $date = new \DateTimeImmutable('@' . self::DATE_AG);
        $this->connection->insert('afup_assemblee_generale_question', ['id' => 1, 'date' => self::DATE_AG, 'label' => 'Question', 'created_at' => '2026-01-01']);
        foreach ([self::ID => 'oui', self::ID_AUTRE => 'non'] as $id => $valeur) {
            $this->connection->insert('afup_vote_assemblee_generale', ['afup_assemblee_generale_question_id' => 1, 'afup_personnes_physiques_id' => $id, 'weight' => 2, 'value' => $valeur, 'created_at' => '2026-01-01']);
            $this->connection->insert('afup_presences_assemblee_generale', ['id_personne_physique' => $id, 'date' => self::DATE_AG, 'presence' => 1]);
        }
        $votes = self::getContainer()->get(VoteRepository::class);
        $presences = self::getContainer()->get(PresenceRepository::class);
        $resultats = $votes->getResultsForQuestionId(1);
        self::assertSame(2, $resultats['oui']);

        $this->effacer();

        self::assertSame($resultats, $votes->getResultsForQuestionId(1));
        self::assertSame(2, $presences->countAttendees($date));
        self::assertCount(2, $presences->getAttendees($date));
    }

    public function testLesLogsSontAnonymises(): void
    {
        $logs = [
            'Ajout de la personne physique Paul Martin' => 'Ajout de la personne physique [effacé]',
            'Modification de la personne physique paul martin (5)' => 'Modification de la personne physique [effacé] (5)',
            'Vérification par un partenaire de : Martin - Paul - paul_martin@example.com' => 'Vérification par un partenaire de : [effacé] - [effacé]',
            "Modification des coordonnées de l'utilisateur pmartin effectuée avec succès." => "Modification des coordonnées de l'utilisateur [effacé] effectuée avec succès.",
            'Envoi à ' . self::EMAIL_SLACK . '.' => 'Envoi à [effacé].',
            // Ne concernent pas la personne : « _ » n'est pas un joker et seuls les mots entiers sont masqués
            'Ajout de la personne physique Paul Martinez' => 'Ajout de la personne physique Paul Martinez',
            'Envoi à paulXmartin@example.com' => 'Envoi à paulXmartin@example.com',
            'Ajout de la feuille pmartin2' => 'Ajout de la feuille pmartin2',
        ];
        foreach (array_keys($logs) as $texte) {
            $this->connection->insert('afup_logs', ['date' => 1700000000, 'texte' => $texte]);
        }

        $effacement = $this->effacer();

        self::assertSame(array_values($logs), $this->connection->fetchFirstColumn('SELECT texte FROM afup_logs ORDER BY id'));
        self::assertSame(5, $effacement->bilan['lignes']['afup_logs']);
    }

    public function testLeRegistreNeContientAucuneDonneePersonnelle(): void
    {
        $this->connection->insert('afup_personnes_morales', ['nom' => 'Martin', 'email' => self::EMAIL, 'adresse' => '']);

        $this->effacer();

        $registre = self::getContainer()->get(EffacementRepository::class)->findAll();
        self::assertCount(1, $registre);
        self::assertSame(self::ID, $registre[0]->idPersonnePhysique);
        self::assertSame(self::ID_ADMIN, $registre[0]->idAdministrateur);
        self::assertSame('2026-01-15', $registre[0]->dateDemande->format('Y-m-d'));
        self::assertSame(['Contact de personnes morales' => 1], $registre[0]->bilan['aVerifier']);
        self::assertSame([], $registre[0]->listesMailchimpATraiter());
        // Sans fiche de conférencier, l'index de recherche n'est pas reconstruit
        self::assertSame([], $registre[0]->bilan['conferences']);
        self::assertSame(0, $this->indexation()->executions);

        $brut = implode('|', $this->ligne('afup_rgpd_effacement', $registre[0]->id));
        self::assertDoesNotMatchRegularExpression('/martin|paul|example/i', $brut);
    }

    public function testLesDeuxEmailsSontSupprimesDesListesMailchimp(): void
    {
        $effacement = $this->effacer();

        self::assertSame(['membres', 'newsletter', 'veille'], array_keys($effacement->bilan['mailchimp']));
        // Les listes des membres et de la newsletter sont sur le même compte Mailchimp
        foreach (['app.mailchimp_client' => 4, 'app.mailchimp_techletter_client' => 2] as $service => $nombre) {
            self::assertCount($nombre, $this->clientMailchimp($service)->posts);
            $posts = implode('|', $this->clientMailchimp($service)->posts);
            self::assertStringContainsString(md5(strtolower(self::EMAIL)) . '/actions/delete-permanent', $posts);
            self::assertStringContainsString(md5(self::EMAIL_SLACK) . '/actions/delete-permanent', $posts);
        }
    }

    public function testUnEchecMailchimpNAnnulePasLEffacement(): void
    {
        $this->clientMailchimp('app.mailchimp_techletter_client')->codeHttp = 500;

        $effacement = $this->effacer();

        self::assertSame(['veille'], $effacement->listesMailchimpATraiter());
        self::assertSame('supprimé', $this->ligne('afup_personnes_physiques', self::ID)['nom']);
        self::assertStringContainsString('echec', (string) $this->ligne('afup_rgpd_effacement', $effacement->id)['bilan']);
    }

    public function testUneErreurAnnuleTout(): void
    {
        $this->insererCotisation(1, self::ID, 0);
        $user = $this->user();
        // Échoue à la dernière étape de la transaction
        $this->connection->executeStatement('DROP TABLE afup_rgpd_effacement');

        try {
            self::getContainer()->get(EffacementCompte::class)->effacer($user, new \DateTimeImmutable('2026-01-15'), self::ID_ADMIN);
            self::fail('Une exception était attendue.');
        } catch (DBALException) {
        }

        self::assertSame('Martin', $this->ligne('afup_personnes_physiques', self::ID)['nom']);
        self::assertSame('Commentaire', $this->ligne('afup_cotisations', 1)['commentaires']);
        self::assertSame([], $this->clientMailchimp('app.mailchimp_client')->posts);
    }

    public function testUnCompteNEstPasEffaceDeuxFois(): void
    {
        $user = $this->user();
        $this->effacer();

        $this->expectException(\RuntimeException::class);
        self::getContainer()->get(EffacementCompte::class)->effacer($user, new \DateTimeImmutable('2026-01-15'), self::ID_ADMIN);
    }

    public function testLeCompteEffaceNEstPasReactive(): void
    {
        // Cotisation en cours : update-user-state réactiverait un compte non exclu
        $this->insererCotisation(1, self::ID, 0);
        $this->insererCotisation(2, self::ID_AUTRE, 0);
        $this->effacer();

        \assert(self::$kernel !== null);
        new CommandTester(new Application(self::$kernel)->find('update-user-state'))->execute([]);

        self::assertEquals(0, $this->ligne('afup_personnes_physiques', self::ID)['etat']);
        self::assertEquals(1, $this->ligne('afup_personnes_physiques', self::ID_AUTRE)['etat']);

        $repository = self::getContainer()->get(UserRepository::class);
        foreach ([$repository->loadAll(), $repository->search(onlyActive: false), $repository->getActiveMembers()] as $users) {
            self::assertSame([self::ID_AUTRE], array_map(static fn(User $user): int => $user->getId(), array_values(iterator_to_array($users))));
        }
        self::assertCount(0, $repository->search(userId: self::ID, onlyActive: false));
        self::assertTrue($repository->get(self::ID)?->estSupprime());
    }

    public function testLesBilletsSontAnonymises(): void
    {
        $this->insererEvenement();
        $this->connection->insert('afup_facturation_forum', ['reference' => 'F1', 'montant' => 100, 'email' => self::EMAIL, 'nom' => 'Martin', 'prenom' => 'Paul', 'adresse' => '1 rue du Test', 'id_pays' => 'FR', 'id_forum' => 90, 'date_facture' => 1700000000]);
        $this->connection->insert('afup_facturation_forum', ['reference' => 'F2', 'montant' => 0, 'email' => self::EMAIL, 'adresse' => '', 'id_forum' => 90]);
        $this->insererBillet(1, 'F1', 'Paul', 'Martin', strtoupper(self::EMAIL));
        // Nom et prénom inversés, invitation gratuite
        $this->insererBillet(2, 'F2', 'MARTIN', 'Pàul', self::EMAIL_SLACK);
        // Billet acheté pour quelqu'un d'autre avec le même email, puis homonyme
        $this->insererBillet(3, 'F1', 'Jeanne', 'Durand', self::EMAIL);
        $this->insererBillet(4, 'F3', 'Paul', 'Martin', 'homonyme@example.com');
        $autres = [$this->ligne('afup_inscription_forum', 3), $this->ligne('afup_inscription_forum', 4)];

        $effacement = $this->effacer();

        self::assertSame(2, $effacement->bilan['lignes']['afup_inscription_forum']);
        self::assertSame([
            'Billets avec le même email mais un autre nom (ids : 3)' => 1,
            'Billets avec le même nom mais un autre email (ids : 4)' => 1,
        ], $effacement->bilan['aVerifier']);
        foreach ([1, 2] as $id) {
            $billet = $this->ligne('afup_inscription_forum', $id);
            self::assertSame('Compte supprimé', $billet['prenom'] . ' ' . $billet['nom']);
            self::assertStringEndsWith('@example.invalid', (string) $billet['email']);
            foreach (['telephone', 'commentaires', 'genre', 'nearest_office', 'qr_code'] as $colonne) {
                self::assertNull($billet[$colonne], $colonne);
            }
            self::assertSame('', $billet['civilite']);
            self::assertEquals(100, $billet['montant']);
            self::assertEquals(4, $billet['etat']);
            unset($billet['nom_facture']);
            self::assertDoesNotMatchRegularExpression('/martin|paul/i', implode('|', $billet));
        }
        self::assertSame($autres, [$this->ligne('afup_inscription_forum', 3), $this->ligne('afup_inscription_forum', 4)]);

        // La facture payante cite toujours la personne, pas l'invitation gratuite
        $inscriptions = self::getContainer()->get(InscriptionRepository::class);
        self::assertSame(['Paul Martin', 'Jeanne Durand'], array_column($inscriptions->getWithTicketTypeByReference('F1'), 'personne_inscrite'));
        self::assertSame(['Compte supprimé'], array_column($inscriptions->getWithTicketTypeByReference('F2'), 'personne_inscrite'));
    }

    public function testLesFacturesDePlusDeDixAnsNeGardentPasLIdentite(): void
    {
        $annee = (int) date('Y');
        // Dernier jour purgé, puis premier jour conservé
        $dates = [1 => new \DateTimeImmutable(($annee - 11) . '-12-31 12:00'), 2 => new \DateTimeImmutable(($annee - 10) . '-01-01 12:00')];
        $this->insererEvenement();
        foreach ($dates as $id => $date) {
            $this->insererCotisation($id, self::ID, 0);
            $this->connection->update('afup_cotisations', ['date_facture' => $date->format('Y-m-d H:i:s')], ['id' => $id]);
            $this->connection->insert('afup_facturation_forum', ['reference' => 'F' . $id, 'montant' => 100, 'email' => self::EMAIL, 'nom' => 'Martin', 'prenom' => 'Paul', 'adresse' => '1 rue du Test', 'ville' => 'LYON', 'id_forum' => 90, 'date_facture' => $date->getTimestamp()]);
            $this->insererBillet($id, 'F' . $id, 'Paul', 'Martin', self::EMAIL);
        }
        // Personne non effacée : sa facture ancienne ne change pas
        $this->connection->insert('afup_facturation_forum', ['reference' => 'F3', 'montant' => 100, 'email' => 'jeanne@example.com', 'nom' => 'Durand', 'prenom' => 'Jeanne', 'adresse' => '2 rue du Test', 'id_forum' => 90, 'date_facture' => $dates[1]->getTimestamp()]);
        $this->insererBillet(3, 'F3', 'Jeanne', 'Durand', 'jeanne@example.com');

        $this->effacer();

        self::assertNull($this->ligne('afup_cotisations', 1)['destinataire_facture']);
        self::assertNull($this->ligne('afup_cotisations', 1)['informations_reglement']);
        self::assertNull($this->ligne('afup_cotisations', 1)['reference_client']);
        self::assertNotNull($this->ligne('afup_cotisations', 2)['destinataire_facture']);
        self::assertSame('VIR-1', $this->ligne('afup_cotisations', 2)['informations_reglement']);
        self::assertSame('REF-1', $this->ligne('afup_cotisations', 2)['reference_client']);
        self::assertNull($this->ligne('afup_inscription_forum', 1)['nom_facture']);
        self::assertSame('Paul Martin', $this->ligne('afup_inscription_forum', 2)['nom_facture']);
        self::assertSame(
            [['supprimé', '', '', 'supprime@example.invalid'], ['Martin', '1 rue du Test', 'LYON', 'supprime@example.invalid'], ['Durand', '2 rue du Test', '', 'jeanne@example.com']],
            $this->connection->fetchAllNumeric('SELECT nom, adresse, ville, email FROM afup_facturation_forum ORDER BY reference'),
        );

        // La tâche mensuelle purge les factures qui arrivent à échéance plus tard
        $this->connection->update('afup_cotisations', ['date_facture' => $dates[1]->format('Y-m-d H:i:s')], ['id' => 2]);
        $this->connection->update('afup_facturation_forum', ['date_facture' => $dates[1]->getTimestamp()], ['reference' => 'F2']);
        self::assertSame(3, self::getContainer()->get(PurgeFactures::class)->purger());
        self::assertNull($this->ligne('afup_cotisations', 2)['destinataire_facture']);
        self::assertNull($this->ligne('afup_inscription_forum', 2)['nom_facture']);
        self::assertSame(['Compte supprimé', ''], $this->acheteur('F2'));
        self::assertSame(['Jeanne Durand', '2 rue du Test'], $this->acheteur('F3'));
        self::assertSame(0, self::getContainer()->get(PurgeFactures::class)->purger());
    }

    public function testLesFacturesDeLAcheteurSontPurgeesSelonLeurEtat(): void
    {
        $this->insererEvenement();
        $recent = time();
        $ancien = new \DateTimeImmutable('-12 years')->getTimestamp();
        $emise = ['date_facture' => $recent, 'facturation' => 1, 'etat' => 4];
        $jamaisEmise = ['date_facture' => null, 'facturation' => 0];

        // Achats pour quelqu'un d'autre : aucun billet au nom de l'acheteur
        $this->insererFacture('ACHAT-RECENT', 'Paul', 'Martin', self::EMAIL, $emise);
        $this->insererBillet(1, 'ACHAT-RECENT', 'Jeanne', 'Durand', 'jeanne@example.com');
        $this->insererFacture('ACHAT-ANCIEN', 'Paul', 'Martin', self::EMAIL, ['date_facture' => $ancien] + $emise);
        $this->insererBillet(2, 'ACHAT-ANCIEN', 'Jeanne', 'Durand', 'jeanne@example.com');
        // Casse, accents, et nom et prénom inversés ; la première n'est trouvée que par le billet
        $this->insererFacture('PAR-BILLET', 'MARTIN', 'Pàul', 'autre-adresse@example.com', ['date_facture' => $ancien] + $emise);
        $this->insererBillet(3, 'PAR-BILLET', 'Paul', 'Martin', self::EMAIL);
        $this->insererFacture('INVERSEE', 'martin', 'paul', strtoupper(self::EMAIL), ['date_facture' => $ancien] + $emise);
        // Gratuite : jamais de pièce comptable à conserver
        $this->insererFacture('GRATUITE', 'Paul', 'Martin', self::EMAIL, ['montant' => 0] + $emise);
        // Commandes abandonnées, annulées, en erreur ou refusées, jamais facturées
        foreach ([0, 1, 2, 3] as $etat) {
            $this->insererFacture('ABANDON-' . $etat, 'Paul', 'Martin', self::EMAIL, ['etat' => $etat] + $jamaisEmise);
            $this->insererBillet(10 + $etat, 'ABANDON-' . $etat, 'Paul', 'Martin', self::EMAIL);
        }
        // À conserver : annulées après facturation (la seconde sans date), et virement attendu
        $this->insererFacture('ANNULEE-FACTUREE', 'Paul', 'Martin', self::EMAIL, ['etat' => 1] + $emise);
        $this->insererFacture('ANNULEE-SANS-DATE', 'Paul', 'Martin', self::EMAIL, ['etat' => 1, 'date_facture' => null] + $emise);
        $this->insererBillet(20, 'ANNULEE-SANS-DATE', 'Paul', 'Martin', self::EMAIL);
        $this->insererFacture('VIREMENT', 'Paul', 'Martin', self::EMAIL, ['etat' => 6] + $jamaisEmise);
        // Indépendant : sa société et son adresse le désignent
        $this->insererFacture('SOCIETE', 'Paul', 'Martin', self::EMAIL, ['montant' => 0, 'societe' => 'Paul Martin EI', 'code_postal' => '69001', 'ville' => 'LYON', 'informations_reglement' => 'Commande Paul'] + $emise);
        // Pas à son nom : même email, puis billet payé par quelqu'un d'autre ou par un sponsor sans nom
        $this->insererFacture('F202690-0101-DURAN-ab12c', 'Jeanne', 'Durand', self::EMAIL, $emise);
        $this->insererFacture('PAR-JEANNE', 'Jeanne', 'Durand', 'jeanne@example.com', $emise);
        $this->insererBillet(21, 'PAR-JEANNE', 'Paul', 'Martin', self::EMAIL);
        $this->insererFacture('SPONSOR', null, null, 'bureau@example.com', ['montant' => 0, 'societe' => 'MyCorp'] + $emise);
        $this->insererBillet(22, 'SPONSOR', 'Paul', 'Martin', self::EMAIL);

        $effacement = $this->effacer();

        foreach (['ACHAT-RECENT', 'ANNULEE-FACTUREE', 'ANNULEE-SANS-DATE', 'VIREMENT'] as $reference) {
            self::assertSame(['Paul Martin', '1 rue du Test'], $this->acheteur($reference), $reference);
        }
        foreach (['ACHAT-ANCIEN', 'PAR-BILLET', 'INVERSEE', 'GRATUITE', 'ABANDON-0', 'ABANDON-1', 'ABANDON-2', 'ABANDON-3', 'SOCIETE'] as $reference) {
            self::assertSame(['Compte supprimé', ''], $this->acheteur($reference), $reference);
        }
        self::assertSame(
            [null, '', '', null],
            $this->connection->fetchNumeric("SELECT societe, code_postal, ville, informations_reglement FROM afup_facturation_forum WHERE reference = 'SOCIETE'"),
        );
        foreach ([10, 11, 12, 13] as $id) {
            self::assertNull($this->ligne('afup_inscription_forum', $id)['nom_facture']);
        }
        self::assertSame('Paul Martin', $this->ligne('afup_inscription_forum', 21)['nom_facture']);

        // L'email part tout de suite, même des factures conservées
        self::assertSame(13, $effacement->bilan['lignes']['afup_facturation_forum']);
        self::assertSame(
            ['F202690-0101-DURAN-ab12c' => self::EMAIL, 'PAR-JEANNE' => 'jeanne@example.com', 'SPONSOR' => 'bureau@example.com'],
            $this->connection->fetchAllKeyValue("SELECT reference, email FROM afup_facturation_forum WHERE email <> 'supprime@example.invalid' ORDER BY reference"),
        );
        self::assertSame(['Jeanne Durand', '1 rue du Test'], $this->acheteur('PAR-JEANNE'));
        // Sans les lettres du nom que contient la référence
        self::assertSame(["Factures d'évènement avec le même email mais un autre nom (fin des références : ab12c)" => 1], $effacement->bilan['aVerifier']);

        // Un virement jamais reçu, annulé après l'effacement, n'a plus à être conservé
        $this->connection->update('afup_facturation_forum', ['etat' => 1], ['reference' => 'VIREMENT']);
        self::assertSame(1, self::getContainer()->get(PurgeFactures::class)->purger());
        self::assertSame(['Compte supprimé', ''], $this->acheteur('VIREMENT'));
    }

    public function testLesBilletsAchetesNePointentPlusVersLeCompte(): void
    {
        $this->insererEvenement();
        // Billet pris par la personne pour quelqu'un d'autre, puis personne morale de même identifiant et autre compte
        foreach ([1 => [self::ID, 0], 2 => [self::ID, 1], 3 => [self::ID_AUTRE, 0]] as $id => [$membre, $type]) {
            $this->insererBillet($id, 'F' . $id, 'Jeanne', 'Durand', 'jeanne@example.com');
            $this->connection->update('afup_inscription_forum', ['id_member' => $membre, 'member_type' => $type], ['id' => $id]);
        }

        $this->effacer();

        self::assertEquals(
            [[null, null, 'Durand'], [self::ID, 1, 'Durand'], [self::ID_AUTRE, 0, 'Durand']],
            $this->connection->fetchAllNumeric('SELECT id_member, member_type, nom FROM afup_inscription_forum ORDER BY id'),
        );
    }

    public function testLesFichesDeConferencierSontAnonymisees(): void
    {
        $this->insererEvenement();
        foreach ([1, 2] as $id) {
            $this->connection->insert('afup_user_github', ['id' => $id, 'github_id' => 100 + $id, 'login' => 'gh' . $id, 'name' => 'Nom ' . $id, 'profile_url' => 'https://github.com/gh' . $id, 'avatar_url' => 'a', 'afup_crew' => 1]);
            $this->connection->insert('afup_conferenciers_personnes', ['id' => $id, 'slug' => $id === 1 ? 'paul-martin' : 'personne-' . $id]);
        }
        $this->insererFiche(1, 'Paul', 'Martin', self::EMAIL, 1, null);
        // Même compte GitHub, puis même personne que la précédente : autres emails, nom écrit autrement
        $this->insererFiche(2, 'Paul', 'Martin', 'ancien@example.com', 1, 1);
        $this->insererFiche(3, 'MARTIN', 'Pàul', 'autre-ancien@example.com', null, 1);
        // Co-conférencière qui utilise le même email
        $this->insererFiche(4, 'Jeanne', 'Durand', self::EMAIL, 2, 2);
        // Billet pris avec l'email d'une ancienne fiche
        $this->insererBillet(1, 'F1', 'Paul', 'Martin', 'ancien@example.com');
        foreach ([1, 3, 4] as $id) {
            $this->connection->insert('afup_conferenciers_sessions', ['session_id' => 7, 'conferencier_id' => $id]);
        }
        $logs = [
            'Fiche de ancien@example.com, page /talks/speakers/paul-martin' => 'Fiche de [effacé], page /talks/speakers/[effacé]',
            'Connexion GitHub de gh1' => 'Connexion GitHub de [effacé]',
            // Page et compte GitHub de quelqu'un d'autre
            'Page personne-2, compte gh2' => 'Page personne-2, compte gh2',
        ];
        foreach (array_keys($logs) as $texte) {
            $this->connection->insert('afup_logs', ['date' => 1700000000, 'texte' => $texte]);
        }
        $this->connection->insert('afup_techletter_unsubscriptions', ['email' => 'ancien@example.com', 'unsubscription_date' => '2026-01-01']);
        $autre = $this->fiche(4);
        $photos = self::getContainer()->getParameter('kernel.project_dir') . '/htdocs/uploads/speakers/90';
        $fichiers = new Filesystem();

        try {
            foreach (['originals/1.jpg', 'thumbnails/1.jpg', 'originals/3.png', 'originals/4.jpg'] as $photo) {
                $fichiers->dumpFile($photos . '/' . $photo, 'photo');
            }

            $effacement = $this->effacer();

            foreach (['originals/1.jpg', 'thumbnails/1.jpg', 'originals/3.png'] as $photo) {
                self::assertFileDoesNotExist($photos . '/' . $photo);
            }
            self::assertFileExists($photos . '/originals/4.jpg');
        } finally {
            $fichiers->remove($photos);
        }

        foreach ([1, 2, 3] as $id) {
            $fiche = $this->fiche($id);
            self::assertSame('Speaker anonyme', $fiche['prenom'] . ' ' . $fiche['nom']);
            self::assertSame('', $fiche['civilite']);
            foreach (['personne_id', 'user_github', 'societe', 'biographie', 'phone_number', 'photo', 'twitter', 'special_diet_description'] as $colonne) {
                self::assertNull($fiche[$colonne], $colonne);
            }
            self::assertDoesNotMatchRegularExpression('/martin|paul|secret/i', implode('|', $fiche));
        }
        self::assertSame($autre, $this->fiche(4));
        self::assertSame(array_values($logs), $this->connection->fetchFirstColumn('SELECT texte FROM afup_logs ORDER BY id'));
        self::assertSame(0, $this->compter('afup_techletter_unsubscriptions'));
        $posts = implode('|', $this->clientMailchimp('app.mailchimp_client')->posts);
        self::assertStringContainsString(md5('ancien@example.com'), $posts);
        self::assertStringContainsString(md5('autre-ancien@example.com'), $posts);
        self::assertSame(3, $this->compter('afup_conferenciers_sessions'), 'les conférences gardent leurs conférenciers');
        self::assertStringEndsWith('@example.invalid', (string) $this->ligne('afup_inscription_forum', 1)['email']);

        self::assertSame(0, $this->compter('afup_conferenciers_personnes', 'id = 1'));
        self::assertSame(1, $this->compter('afup_conferenciers_personnes', 'id = 2'));
        $github = $this->ligne('afup_user_github', 1);
        self::assertStringStartsWith('supprime-', (string) $github['login']);
        self::assertNull($github['name']);
        self::assertEquals(0, $github['github_id']);
        self::assertSame('gh2', $this->ligne('afup_user_github', 2)['login']);

        self::assertSame([], $effacement->bilan['fichesConferencier'], 'les photos sont supprimées : les ids ne servent plus');
        self::assertSame([], $effacement->conferencesATraiter());
        self::assertSame(1, $this->indexation()->executions);
        self::assertSame([
            'Fiches de conférencier avec le même email mais un autre nom (ids : 4)' => 1,
            'Conférences à relire (titre, résumé, notes internes, verbatim, transcription, vidéo, support, posts, interview, pages externes)' => 1,
        ], $effacement->bilan['aVerifier']);
    }

    public function testUneFicheLieeAUnAutreNomNEstPasEffacee(): void
    {
        $this->insererEvenement();
        foreach ([1, 2] as $id) {
            $this->connection->insert('afup_user_github', ['id' => $id, 'github_id' => 100 + $id, 'login' => 'gh' . $id, 'name' => 'Nom ' . $id, 'profile_url' => '', 'avatar_url' => '', 'afup_crew' => 0]);
            $this->connection->insert('afup_conferenciers_personnes', ['id' => $id, 'slug' => 'personne-' . $id]);
        }
        $this->insererFiche(1, 'Paul', 'Martin', self::EMAIL, 1, 1);
        // Liée par erreur au compte GitHub de Paul, puis autre fiche de la même personne
        $this->insererFiche(2, 'Jeanne', 'Durand', 'jeanne@example.com', 1, 2);
        $this->insererFiche(3, 'Jeanne', 'Durand', 'jeanne@example.com', 2, 2);
        // Homonyme, ou ancien email de Paul
        $this->insererFiche(4, 'Paul', 'Martin', 'inconnu@example.com', null, null);
        // Même email et même page publique que Paul
        $this->insererFiche(5, 'Jeanne', 'Durand', self::EMAIL, null, 1);
        $autres = array_map($this->fiche(...), [2, 3, 4, 5]);

        $elements = self::getContainer()->get(RechercheBilletsEtConferences::class)->rechercher($this->user());
        self::assertSame(
            [[1, 'Paul Martin', 'Forum', true], [5, 'Jeanne Durand', 'Forum', false], [2, 'Jeanne Durand', 'Forum', false], [4, 'Paul Martin', 'Forum', false]],
            array_map(static fn(FicheConferencier $fiche): array => [$fiche->id, $fiche->nom, $fiche->evenement, $fiche->aEffacer], $elements->fiches),
        );

        $effacement = $this->effacer();

        self::assertSame('anonyme', $this->fiche(1)['nom']);
        self::assertSame($autres, array_map($this->fiche(...), [2, 3, 4, 5]));
        self::assertSame(['personne-1', 'personne-2'], $this->connection->fetchFirstColumn('SELECT slug FROM afup_conferenciers_personnes ORDER BY id'));
        self::assertSame(['gh1', 'gh2'], $this->connection->fetchFirstColumn('SELECT login FROM afup_user_github ORDER BY id'));
        self::assertSame([
            'Fiches de conférencier avec le même email mais un autre nom (ids : 5)' => 1,
            'Fiches de conférencier avec le même nom mais un autre email (ids : 4)' => 1,
            'Fiches de conférencier liées mais à un autre nom (ids : 2)' => 1,
            'Pages publiques de conférencier aussi liées à une fiche à un autre nom (ids : 1)' => 1,
            'Comptes GitHub aussi liés à une fiche à un autre nom (ids : 1)' => 1,
        ], $effacement->bilan['aVerifier']);
    }

    public function testLesBilletsAchetesAvecUnAncienEmailSontAnonymises(): void
    {
        $this->insererEvenement();
        $this->insererFacture('F1', 'Paul', 'Martin', 'ancien@example.com', ['date_facture' => time(), 'facturation' => 1, 'etat' => 4]);
        $this->insererBillet(1, 'F1', 'Paul', 'Martin', 'ancien@example.com');
        // Achetés avec le compte pour quelqu'un d'autre, puis sans nom
        $this->insererBillet(2, 'F2', 'Jeanne', 'Durand', 'jeanne@example.com');
        $this->insererBillet(3, 'F2', '', '', 'inconnu@example.com');
        $this->connection->executeStatement('UPDATE afup_inscription_forum SET id_member = ?, member_type = 0', [self::ID]);
        // Homonyme lié à une personne morale de même identifiant
        $this->insererBillet(4, 'F4', 'Pàul', 'MARTIN', 'homonyme@example.com');
        $this->connection->update('afup_inscription_forum', ['id_member' => self::ID, 'member_type' => 1], ['id' => 4]);
        $this->insererFacture('F202690-0101-MARTI-ab12c', 'Martin', 'Paul', 'homonyme@example.com', []);

        $effacement = $this->effacer();

        self::assertSame(
            ['supprimé', 'Durand', '', 'MARTIN'],
            $this->connection->fetchFirstColumn('SELECT nom FROM afup_inscription_forum ORDER BY id'),
        );
        self::assertSame('supprime@example.invalid', $this->connection->fetchOne("SELECT email FROM afup_facturation_forum WHERE reference = 'F1'"));
        self::assertStringContainsString(md5('ancien@example.com'), implode('|', $this->clientMailchimp('app.mailchimp_client')->posts));
        self::assertSame([
            'Billets avec le même nom mais un autre email (ids : 4)' => 1,
            "Factures d'évènement avec le même nom mais un autre email (fin des références : ab12c)" => 1,
        ], $effacement->bilan['aVerifier']);
    }

    public function testLEmailPrincipalDUnAutreCompteNEstPasTraite(): void
    {
        $this->connection->update('afup_personnes_physiques', ['slack_alternate_email' => 'Autre@example.com'], ['id' => self::ID]);
        $this->connection->insert('afup_techletter_unsubscriptions', ['email' => 'autre@example.com', 'unsubscription_date' => '2026-01-01']);
        $this->insererFiche(1, 'Paul', 'Martin', 'autre@example.com', null, null);

        $elements = self::getContainer()->get(RechercheBilletsEtConferences::class)->rechercher($this->user());
        self::assertSame([strtolower(self::EMAIL)], $elements->emails);
        self::assertSame(['autre@example.com'], $elements->emailsExclus);

        $effacement = $this->effacer();

        self::assertSame(1, $this->compter('afup_techletter_unsubscriptions'));
        self::assertStringNotContainsString(md5('autre@example.com'), implode('|', $this->clientMailchimp('app.mailchimp_client')->posts));
        self::assertSame(['Fiches de conférencier avec le même nom mais un autre email (ids : 1)' => 1], $effacement->bilan['aVerifier']);
    }

    public function testLaDateDUneAncienneCotisationTientCompteDuNumeroDeFacture(): void
    {
        $annee = (int) date('Y');
        $numeros = [1 => 'COTIS-' . ($annee - 5) . '-10', 2 => ($annee - 10) . '-10', 3 => ($annee - 11) . '-10', 4 => '12015', 5 => 'COTIS-' . ($annee - 11) . '-7'];
        foreach ($numeros as $id => $numero) {
            $this->insererCotisation($id, self::ID, 0);
            $this->connection->update('afup_cotisations', ['numero_facture' => $numero, 'date_facture' => null, 'date_debut' => strtotime('-12 years')], ['id' => $id]);
        }
        // Date de début plus récente que le numéro
        $this->connection->update('afup_cotisations', ['date_debut' => time()], ['id' => 5]);

        $this->effacer();

        self::assertSame(
            ['1', '2', '5'],
            array_map(strval(...), $this->connection->fetchFirstColumn('SELECT id FROM afup_cotisations WHERE destinataire_facture IS NOT NULL ORDER BY id')),
        );
    }

    public function testUneCommandeRecenteNonPayeeGardeLIdentite(): void
    {
        $this->insererEvenement();
        foreach ([0, 1, 2, 3] as $etat) {
            $this->insererFacture('RECENTE-' . $etat, 'Paul', 'Martin', self::EMAIL, ['etat' => $etat]);
            $this->insererBillet(1 + $etat, 'RECENTE-' . $etat, 'Paul', 'Martin', self::EMAIL);
        }
        $this->connection->executeStatement('UPDATE afup_inscription_forum SET date = ?', [strtotime('-29 days')]);

        $this->effacer();

        foreach ([0 => 'Paul Martin', 1 => null, 2 => 'Paul Martin', 3 => 'Paul Martin'] as $etat => $nom) {
            self::assertSame($nom ?? 'Compte supprimé', $this->acheteur('RECENTE-' . $etat)[0]);
            self::assertSame($nom, $this->ligne('afup_inscription_forum', 1 + $etat)['nom_facture']);
        }

        // Payée entre-temps, puis délai passé pour les autres
        $this->connection->update('afup_facturation_forum', ['etat' => 4, 'facturation' => 1, 'date_facture' => time()], ['reference' => 'RECENTE-0']);
        $this->connection->executeStatement('UPDATE afup_inscription_forum SET date = ?', [strtotime('-31 days')]);
        self::assertSame(4, self::getContainer()->get(PurgeFactures::class)->purger());
        self::assertSame(['Paul Martin', '1 rue du Test'], $this->acheteur('RECENTE-0'));
        self::assertSame(['Compte supprimé', ''], $this->acheteur('RECENTE-2'));
        self::assertSame(['Compte supprimé', ''], $this->acheteur('RECENTE-3'));
    }

    public function testUneCotisationPayeeApresLEffacementGardeLeDestinataire(): void
    {
        $this->insererCotisation(1, self::ID, 0);
        $this->insererCotisation(2, self::ID_AUTRE, 0);
        $this->effacer();

        $paiement = self::getContainer()->get(OnlinePaymentHandler::class);
        foreach ([self::ID, self::ID_AUTRE] as $id) {
            $commande = 'C2026-150120261200-0-' . $id . '-MARTI';
            $paiement->validerReglementEnLigne($commande . '-' . strtoupper(substr(md5($commande), -3)), 30, 'a', 't');
        }

        $cotisations = self::getContainer()->get(CotisationRepository::class);
        $payee = $cotisations->getLatestByUserTypeAndId(MemberType::MemberPhysical, self::ID);
        self::assertNotNull($payee);
        self::assertNotSame(1, $payee->id);
        self::assertSame('Paul Martin', $payee->destinataireFacture['recipient'] ?? null);
        $autre = $cotisations->getLatestByUserTypeAndId(MemberType::MemberPhysical, self::ID_AUTRE);
        self::assertNotNull($autre);
        self::assertNull($autre->destinataireFacture);

        // Sans destinataire à reprendre, la référence de paiement est quand même purgée à l'échéance
        $this->connection->executeStatement("UPDATE afup_cotisations SET destinataire_facture = NULL, date_facture = '2010-01-01' WHERE id <> 1");
        self::assertSame(1, self::getContainer()->get(PurgeFactures::class)->purger());
        self::assertNull($this->ligne('afup_cotisations', $payee->id)['informations_reglement']);
        self::assertNotNull($this->ligne('afup_cotisations', $autre->id)['informations_reglement']);
        self::assertSame(0, self::getContainer()->get(PurgeFactures::class)->purger());
    }

    public function testLaPersonneEstRetireeDesAssembleesGeneralesAVenir(): void
    {
        $hier = new \DateTimeImmutable('yesterday')->getTimestamp();
        $dates = [$hier, new \DateTimeImmutable('today')->getTimestamp(), new \DateTimeImmutable('+2 months')->getTimestamp()];
        foreach ($dates as $date) {
            $this->connection->insert('afup_presences_assemblee_generale', ['id_personne_physique' => self::ID, 'date' => $date, 'presence' => 1]);
            $this->connection->insert('afup_presences_assemblee_generale', ['id_personne_physique' => self::ID_AUTRE, 'date' => $date, 'presence' => 0, 'id_personne_avec_pouvoir' => self::ID]);
        }
        self::assertSame([self::ID_AUTRE => 'Paul Martinez'], self::getContainer()->get(AssembleesAVenir::class)->pouvoirsRecus(self::ID));

        $effacement = $this->effacer();

        self::assertEquals([$hier], $this->connection->fetchFirstColumn('SELECT date FROM afup_presences_assemblee_generale WHERE id_personne_physique = ?', [self::ID]));
        self::assertEquals(
            [self::ID, 0, 0],
            $this->connection->fetchFirstColumn('SELECT id_personne_avec_pouvoir FROM afup_presences_assemblee_generale WHERE id_personne_physique = ? ORDER BY date', [self::ID_AUTRE]),
        );
        self::assertSame(2, $effacement->bilan['lignes']['afup_presences_assemblee_generale']);
        self::assertSame(
            ['Membres à prévenir, leur pouvoir pour une assemblée générale à venir est annulé (ids : 6)' => 1],
            $effacement->bilan['aVerifier'],
        );
    }

    public function testLeLoginEstRemplaceSurLesFacturesEnvoyees(): void
    {
        $obligatoires = array_fill_keys(['numero_devis', 'societe', 'service', 'adresse', 'code_postal', 'ville', 'id_pays', 'email', 'observation', 'ref_clt1', 'ref_clt2', 'ref_clt3', 'nom', 'prenom', 'tel'], '');
        foreach (['pmartin', 'autre', null] as $i => $login) {
            $this->connection->insert('afup_compta_facture', ['id' => $i + 1, 'envoye_par' => $login, 'date_devis' => '2026-01-01'] + $obligatoires);
        }

        $this->effacer();

        self::assertSame(
            [$this->ligne('afup_personnes_physiques', self::ID)['login'], 'autre', null],
            $this->connection->fetchFirstColumn('SELECT envoye_par FROM afup_compta_facture ORDER BY id'),
        );
    }

    public function testUnEchecDIndexationEstSignale(): void
    {
        $this->insererFiche(1, 'Paul', 'Martin', self::EMAIL, null, null);
        $this->indexation()->echec = true;

        $effacement = $this->effacer();

        self::assertSame(['index'], $effacement->conferencesATraiter());
        self::assertSame('anonyme', $this->fiche(1)['nom']);
    }

    private function effacer(): Effacement
    {
        $effacement = self::getContainer()->get(EffacementCompte::class)->effacer($this->user(), new \DateTimeImmutable('2026-01-15'), self::ID_ADMIN);
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return $effacement;
    }

    private function user(): User
    {
        $user = self::getContainer()->get(UserRepository::class)->search(userId: self::ID, onlyActive: false)->first();
        self::assertInstanceOf(User::class, $user);

        return $user;
    }

    private function cotisation(int $id): Cotisation
    {
        $cotisation = self::getContainer()->get(CotisationRepository::class)->find($id);
        self::assertInstanceOf(Cotisation::class, $cotisation);

        return $cotisation;
    }

    private function clientMailchimp(string $service): FakeMailchimpClient
    {
        $client = self::getContainer()->get($service);
        self::assertInstanceOf(FakeMailchimpClient::class, $client);

        return $client;
    }

    private function indexation(): FakeTalksRunner
    {
        $runner = self::getContainer()->get(Runner::class);
        self::assertInstanceOf(FakeTalksRunner::class, $runner);

        return $runner;
    }

    private function insererEvenement(): void
    {
        $this->connection->insert('afup_forum', ['id' => 90, 'titre' => 'Forum', 'path' => 'forum', 'nb_places' => 10, 'date_debut' => '2020-01-01', 'date_fin' => '2020-01-02']);
    }

    private function insererBillet(int $id, string $reference, string $prenom, string $nom, string $email): void
    {
        $this->connection->insert('afup_inscription_forum', [
            'id' => $id, 'date' => 1700000000, 'reference' => $reference, 'prenom' => $prenom, 'nom' => $nom, 'email' => $email,
            'telephone' => '0102030405', 'commentaires' => 'Paul Martin', 'civilite' => 'M.', 'genre' => 'homme', 'nearest_office' => 'lyon', 'qr_code' => 'qr' . $id,
            'montant' => 100, 'etat' => 4, 'id_forum' => 90,
        ]);
    }

    /**
     * @param array<string, scalar|null> $donnees
     */
    private function insererFacture(string $reference, ?string $prenom, ?string $nom, string $email, array $donnees): void
    {
        $this->connection->insert('afup_facturation_forum', $donnees + [
            'reference' => $reference, 'prenom' => $prenom, 'nom' => $nom, 'email' => $email, 'montant' => 100, 'adresse' => '1 rue du Test', 'id_forum' => 90,
        ]);
    }

    /**
     * @return list<mixed> Prénom et nom, puis adresse
     */
    private function acheteur(string $reference): array
    {
        $acheteur = $this->connection->fetchNumeric("SELECT CONCAT(prenom, ' ', nom), adresse FROM afup_facturation_forum WHERE reference = :reference", ['reference' => $reference]);
        self::assertIsArray($acheteur);

        return $acheteur;
    }

    private function insererFiche(int $id, string $prenom, string $nom, string $email, ?int $compteGithub, ?int $personne): void
    {
        $this->connection->insert('afup_conferenciers', [
            'conferencier_id' => $id, 'id_forum' => 90, 'prenom' => $prenom, 'nom' => $nom, 'email' => $email, 'user_github' => $compteGithub,
            'personne_id' => $personne, 'civilite' => 'M.', 'societe' => 'secret', 'biographie' => 'secret', 'phone_number' => 'secret', 'photo' => $id . '.jpg',
            'twitter' => 'secret', 'special_diet_description' => 'secret', 'referent_person' => 'secret',
        ]);
    }

    /**
     * @return array<string, scalar|null>
     */
    private function fiche(int $id): array
    {
        /** @var array<string, scalar|null>|false $fiche */
        $fiche = $this->connection->fetchAssociative('SELECT * FROM afup_conferenciers WHERE conferencier_id = :id', ['id' => $id]);
        self::assertIsArray($fiche);

        return $fiche;
    }

    /**
     * @param array<string, scalar|null> $donnees
     */
    private function insererPersonne(int $id, array $donnees): void
    {
        $this->connection->insert('afup_personnes_physiques', ['id' => $id] + $donnees);
    }

    private function insererCotisation(int $id, int $idPersonne, int $typePersonne): void
    {
        $this->connection->insert('afup_cotisations', [
            'id' => $id,
            'id_personne' => $idPersonne,
            'type_personne' => $typePersonne,
            'montant' => 30,
            'date_debut' => time() - 86400,
            'date_fin' => time() + 30 * 86400,
            'numero_facture' => 'COTIS-2026-' . $id,
            'reference_client' => 'REF-1',
            'informations_reglement' => 'VIR-1',
            'commentaires' => 'Commentaire',
            'token' => 'jeton',
        ]);
    }

    /**
     * @return array<string, scalar|null>
     */
    private function ligne(string $table, int $id): array
    {
        /** @var array<string, scalar|null>|false $ligne */
        $ligne = $this->connection->fetchAssociative("SELECT * FROM $table WHERE id = :id", ['id' => $id]);
        self::assertIsArray($ligne);

        return $ligne;
    }

    private function compter(string $table, string $condition = '1 = 1'): int
    {
        $nombre = $this->connection->fetchOne("SELECT COUNT(*) FROM $table WHERE $condition");
        self::assertIsNumeric($nombre);

        return (int) $nombre;
    }
}
