<?php

declare(strict_types=1);

use AppBundle\Association\MemberType;
use AppBundle\Association\Model\User;
use AppBundle\Event\Model\Talk;
use AppBundle\Event\Enum\InscriptionEtat;
use Phinx\Seed\AbstractSeed;

/**
 * Une entreprise dont la fiche publique affiche toutes les statistiques au pluriel : plusieurs personnes rattachées,
 * plusieurs évènements la même année, plusieurs années de présence, plusieurs talks dont un co-animé.
 *
 * Ses évènements et ses talks sont à part : ils ne changent pas ceux des autres seeds (évènement du passé, MyCorp).
 */
class EntreprisePluriel extends AbstractSeed
{
    public const ID_PERSONNE_MORALE = 3;
    // À la suite des personnes de Users.php : les tests qui créent une personne en déduisent son id.
    public const ID_PERSONNE_ALICE = 10;
    public const ID_PERSONNE_BRUNO = 11;
    public const ID_PERSONNE_CONFERENCIER_ALICE = 10;
    public const ID_FORUM_2019 = 10;
    public const ID_AFUP_DAY_2019 = 11;
    public const ID_FORUM_2021 = 12;

    #[\Override]
    public function getDependencies(): array
    {
        // Ces seeds vident les tables complétées ici.
        return ['Users', 'Event', 'Inscriptions', 'Conferenciers', 'ConferenciersPersonnes', 'Session'];
    }

    public function run(): void
    {
        $this->table('afup_personnes_morales')->insert([
            'id' => self::ID_PERSONNE_MORALE,
            'nom' => 'Pluriel',
            'prenom' => 'Paula',
            'email' => 'contact@zorbilux.test',
            'raison_sociale' => 'Zorbilux Logiciels',
            'description' => 'Zorbilux Logiciels conçoit des applications PHP.',
            'siret' => '123123123',
            'adresse' => '3 rue des Pluriels',
            'code_postal' => '44000',
            'ville' => 'NANTES',
            'id_pays' => 'FR',
            'etat' => 1,
            'public_profile_enabled' => 1,
            // Sans logo, l'entreprise n'apparaît pas dans l'annuaire.
            'logo_url' => 'zorbilux.png',
            'max_members' => 3,
        ])->save();

        $this->table('afup_cotisations')->insert([
            'date_debut' => time() - 60 * 60 * 24 * 30,
            'type_personne' => MemberType::MemberCompany->value,
            'id_personne' => self::ID_PERSONNE_MORALE,
            'montant' => 150,
            'date_fin' => time() + 60 * 60 * 24 * 330,
            'numero_facture' => 'COTIS-' . date('Y') . '-300',
        ])->save();

        $personnes = [
            self::ID_PERSONNE_ALICE => ['alice', 'Alice', 'Pluriel', 'alice@zorbilux.test'],
            self::ID_PERSONNE_BRUNO => ['bruno', 'Bruno', 'Pluriel', 'bruno@zorbilux.test'],
        ];
        foreach ($personnes as $id => [$login, $prenom, $nom, $email]) {
            $this->table('afup_personnes_physiques')->insert([
                'id' => $id,
                'login' => $login,
                'mot_de_passe' => md5($login),
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'roles' => '[]',
                'id_personne_morale' => self::ID_PERSONNE_MORALE,
                'etat' => User::STATUS_ACTIVE,
                'adresse' => '',
            ])->save();
        }

        $evenements = [
            self::ID_FORUM_2019 => ['Forum PHP 2019', 'forumphp2019-pluriel', '2019-10-24'],
            self::ID_AFUP_DAY_2019 => ['AFUP Day 2019', 'afupday2019-pluriel', '2019-05-17'],
            self::ID_FORUM_2021 => ['Forum PHP 2021', 'forumphp2021-pluriel', '2021-10-14'],
        ];
        foreach ($evenements as $id => [$titre, $path, $debut]) {
            $this->table('afup_forum')->insert([
                'id' => $id,
                'titre' => $titre,
                'path' => $path,
                'nb_places' => 100,
                'date_debut' => $debut,
                'date_fin' => date('Y-m-d', strtotime($debut . ' +1 day')),
                'annee' => (int) substr($debut, 0, 4),
            ])->save();
        }

        // Un billet au nom de l'entreprise, deux billets de personnes rattachées.
        $billets = [
            [self::ID_FORUM_2019, 'Externe', 'Paul', 'paul@prestataire.test', MemberType::MemberCompany, self::ID_PERSONNE_MORALE],
            [self::ID_AFUP_DAY_2019, 'Pluriel', 'Alice', 'alice@zorbilux.test', MemberType::MemberPhysical, null],
            [self::ID_FORUM_2021, 'Pluriel', 'Bruno', 'bruno@zorbilux.test', MemberType::MemberPhysical, null],
        ];
        foreach ($billets as $i => [$evenement, $nom, $prenom, $email, $memberType, $memberId]) {
            $this->table('afup_inscription_forum')->insert([
                'date' => strtotime('2019-04-01'),
                'reference' => 'REF-PLURIEL-' . ($i + 1),
                'montant' => 0,
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'citer_societe' => '0',
                'newsletter_afup' => '0',
                'newsletter_nexen' => '0',
                'id_forum' => $evenement,
                'id_member' => $memberId,
                'member_type' => $memberType->value,
                'etat' => InscriptionEtat::Reglee->value,
            ])->save();
        }

        // Une ligne speaker par personne et par édition.
        $speakers = [
            100 => [self::ID_FORUM_2019, 'Alice', 'alice@zorbilux.test'],
            101 => [self::ID_FORUM_2019, 'Bruno', 'bruno@zorbilux.test'],
            102 => [self::ID_FORUM_2021, 'Alice', 'alice@zorbilux.test'],
        ];
        foreach ($speakers as $id => [$evenement, $prenom, $email]) {
            $this->table('afup_conferenciers')->insert([
                'conferencier_id' => $id,
                'id_forum' => $evenement,
                'prenom' => $prenom,
                'nom' => 'Pluriel',
                'email' => $email,
                'biographie' => 'Bio de ' . $prenom,
            ])->save();
        }

        // Alice a une page speaker (ses deux lignes rattachées à une personne), Bruno non.
        $this->table('afup_conferenciers_personnes')->insert(['id' => self::ID_PERSONNE_CONFERENCIER_ALICE, 'slug' => 'alice-pluriel'])->save();
        $this->execute(sprintf('UPDATE afup_conferenciers SET personne_id = %d WHERE conferencier_id IN (100, 102)', self::ID_PERSONNE_CONFERENCIER_ALICE));

        // Deux talks en 2019, dont un co-animé, et un en 2021.
        $talks = [
            100 => [self::ID_FORUM_2019, 'Écrire au pluriel', '2019-10-24 10:00:00', [100, 101]],
            101 => [self::ID_FORUM_2019, 'Le pluriel en production', '2019-10-24 14:00:00', [101]],
            102 => [self::ID_FORUM_2021, 'Le retour du pluriel', '2021-10-14 10:00:00', [102]],
        ];
        foreach ($talks as $id => [$evenement, $titre, $debut, $speakerIds]) {
            $this->table('afup_sessions')->insert([
                'session_id' => $id,
                'id_forum' => $evenement,
                'date_soumission' => '2019-01-01',
                'titre' => $titre,
                'abstract' => 'Résumé du talk « ' . $titre . ' ».',
                'genre' => Talk::TYPE_FULL_LONG,
                'skill' => 0,
                'plannifie' => 1,
                'language_code' => 'fr',
            ])->save();
            foreach ($speakerIds as $speakerId) {
                $this->table('afup_conferenciers_sessions')->insert(['session_id' => $id, 'conferencier_id' => $speakerId])->save();
            }
            $this->table('afup_forum_planning')->insert([
                'id_session' => $id,
                'debut' => strtotime($debut),
                'fin' => strtotime($debut . ' +40 minutes'),
                'id_forum' => $evenement,
                'keynote' => 0,
            ])->save();
        }
    }
}
