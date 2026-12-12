<?php

declare(strict_types=1);

use AppBundle\Association\MemberType;
use AppBundle\Association\Model\User;
use Phinx\Seed\AbstractSeed;

class Users extends AbstractSeed
{
    public const ID_USER_ADMIN = 1;
    public const ID_USER_EXPIRIE = 2;
    public const ID_USER_PERSONNE_MORALE = 3;
    public const ID_USER_PERSONNE_MORALE_NON_MANAGER = 4;
    public const ID_USER_PERSONNE_PHYSIQUE = 5;
    public const ID_USER_PERSONNE_PHYSIQUE_FIXED_COTISATIONS = 6;
    public const ID_USER_PERSONNE_LIE_PERSONNE_MORALE_FIXED_COTISATIONS = 7;
    public const ID_USER_GESTIONNAIRE_MEMBRES = 8;
    public const ID_USER_LECTEUR_ANTENNES = 9;
    public const ID_USER_LECTEUR_MEMBRES = 10;

    public const ID_PERSONNE_MORALE_MY_CORP = 1;
    public const ID_PERSONNE_MORALE_HELIOS_AEROSPACE = 2;

    public function run(): void
    {
        $data = [
            [
                'id'    => self::ID_PERSONNE_MORALE_MY_CORP,
                'nom' => 'Dupont',
                'prenom' => 'Raoul',
                'email' => 'raoul.dupont@mycorp.fr',
                'raison_sociale' => 'MyCorp',
                'description' => "MyCorp développe des applications PHP sur mesure & accompagne les équipes dans leurs migrations.",
                'siret' => '4445451',
                'adresse' => '12 cours Hopper',
                'code_postal' => '69001',
                'ville' => 'LYON',
                'id_pays' => 'FR',
                'etat' => 1,
                'public_profile_enabled' => 1,
                'max_members' => 3,
            ],
            [
                'id'    => self::ID_PERSONNE_MORALE_HELIOS_AEROSPACE,
                'nom' => 'Ayesa',
                'prenom' => 'Dev',
                'email' => 'dev.ayesa@helios-aerospace.com',
                'raison_sociale' => 'Helios Aerospace',
                'logo_url' => '2.png',
                'siret' => '789456123',
                'adresse' => '8, main road',
                'code_postal' => '77201',
                'ville' => 'Houston, TX',
                'id_pays' => 'FR',
                'etat' => 1,
                'public_profile_enabled' => 1,
                'max_members' => 3,
            ],
        ];

        $table = $this->table('afup_personnes_morales');

        // Table référencée par une clé étrangère (afup_sponsoring_annuel) : MySQL refuse sinon le TRUNCATE.
        $table->getAdapter()->execute('SET FOREIGN_KEY_CHECKS=0;');
        $table->truncate();
        $table->getAdapter()->execute('SET FOREIGN_KEY_CHECKS=1;');

        $table
            ->insert($data)
            ->save()
        ;


        $data = [
            [
                'id'    => self::ID_USER_ADMIN,
                'login' => 'admin',
                'mot_de_passe' => md5('admin'),
                'nom' => 'Admin',
                'prenom' => 'Admin',
                'email' => 'admin@admin.fr',
                // La hiérarchie (config/packages/security.yaml) donne tous les *_WRITER au super admin
                'roles' => json_encode(['ROLE_SUPER_ADMIN']),
                'adresse' => '',
            ],
            // utilisateur ayant expiré, avec une date de cotisation fixe, utile pour les tests
            [
                'id'    => self::ID_USER_EXPIRIE,
                'login' => 'userexpire',
                'mot_de_passe' => md5('userexpire'),
                'nom' => 'Maurice',
                'prenom' => 'Jean',
                'email' => 'userexpire@yahoo.fr',
                'roles' => '',
                'adresse' => '',
            ],
            // utilisateurs avec des cotisations à dates fixes pour les tests
            [
                'id'    => self::ID_USER_PERSONNE_PHYSIQUE_FIXED_COTISATIONS,
                'login' => 'cpike',
                'mot_de_passe' => md5('cpike'),
                'nom' => 'Pike',
                'prenom' => 'Christopher',
                'email' => 'cpike@strafleet.fr',
                'adresse' => '15, main road',
                'code_postal' => '93501-1100',
                'ville' => 'Mojave, CA',
                'roles' => '',
            ],
            [
                'id'    => self::ID_USER_PERSONNE_LIE_PERSONNE_MORALE_FIXED_COTISATIONS,
                'login' => 'dayesa',
                'mot_de_passe' => md5('dayesa'),
                'nom' => 'Ayesa',
                'prenom' => 'Dev',
                'email' => 'dev.ayesa@helios-aerospace.com',
                'roles' => '["ROLE_COMPANY_MANAGER"]',
                'id_personne_morale' => self::ID_PERSONNE_MORALE_HELIOS_AEROSPACE,
                'adresse' => '',
            ],
            [
                'id'    => self::ID_USER_PERSONNE_MORALE,
                'login' => 'edmonddupont',
                'mot_de_passe' => md5('edmonddupont'),
                'nom' => 'Dupont',
                'prenom' => 'Edmond',
                'email' => 'edmond.dupont@mycorp.fr',
                'roles' => '["ROLE_COMPANY_MANAGER"]',
                'id_personne_morale' => self::ID_PERSONNE_MORALE_MY_CORP,
                'adresse' => '',
            ],
            [
                'id'    => self::ID_USER_PERSONNE_MORALE_NON_MANAGER,
                'login' => 'raoul',
                'mot_de_passe' => md5('raoul'),
                'nom' => 'Raoul',
                'prenom' => 'Jan',
                'email' => 'jean.raoul@mycorp.fr',
                'roles' => '[]',
                'id_personne_morale' => self::ID_PERSONNE_MORALE_MY_CORP,
                'etat' => 1,
                'adresse' => '',
            ],
            [
                'id'    => self::ID_USER_PERSONNE_PHYSIQUE,
                'login' => 'paul',
                'mot_de_passe' => md5('paul'),
                'nom' => 'Paul',
                'prenom' => 'Personne',
                'email' => 'paul.personne@mycorp.fr',
                'roles' => '[]',
                'etat' => User::STATUS_ACTIVE,
                'adresse' => '',
            ],
            // gestionnaire du module Membres, sans être super admin
            [
                'id'    => self::ID_USER_GESTIONNAIRE_MEMBRES,
                'login' => 'gestionmembres',
                'mot_de_passe' => md5('gestionmembres'),
                'nom' => 'Zorglub',
                'prenom' => 'Gestion',
                'email' => 'gestion.membres@afup.test',
                'roles' => json_encode(['ROLE_MEMBRES_WRITER']),
                'etat' => User::STATUS_ACTIVE,
                'adresse' => '',
            ],
            // lecteur du module Antennes, sans droit d'écriture
            [
                'id'    => self::ID_USER_LECTEUR_ANTENNES,
                'login' => 'lecteurantennes',
                'mot_de_passe' => md5('lecteurantennes'),
                'nom' => 'Lecteur',
                'prenom' => 'Antennes',
                'email' => 'lecteur.antennes@afup.test',
                'roles' => json_encode(['ROLE_ANTENNES_READER']),
                'etat' => User::STATUS_ACTIVE,
                'adresse' => '',
            ],
            // lecteur du module Membres, sans droit d'écriture
            [
                'id'    => self::ID_USER_LECTEUR_MEMBRES,
                'login' => 'lecteurmembres',
                'mot_de_passe' => md5('lecteurmembres'),
                'nom' => 'Lecteur',
                'prenom' => 'Membres',
                'email' => 'lecteur.membres@afup.test',
                'roles' => json_encode(['ROLE_MEMBRES_READER']),
                'etat' => User::STATUS_ACTIVE,
                'adresse' => '',
            ],
        ];

        $table = $this->table('afup_personnes_physiques');

        $table->truncate();

        $table
            ->insert($data)
            ->save()
        ;

        $now = time();
        $oneMonthInSeconds = 60 * 60 * 24 * 30;

        $dateDebutUserExpire = mktime(17, 32, 15, 7, 13,2018);
        $year = (int) date('Y');

        $data = [
            [
                'date_debut' => $now - $oneMonthInSeconds,
                'type_personne' => MemberType::MemberPhysical->value,
                'id_personne' => self::ID_USER_ADMIN,
                'montant' => 25,
                'date_fin' => $now + $oneMonthInSeconds * 12,
            ],
            [
                'date_debut' => $dateDebutUserExpire,
                'type_personne' => MemberType::MemberPhysical->value,
                'id_personne' => self::ID_USER_EXPIRIE,
                'montant' => 25,
                'date_fin' => $dateDebutUserExpire + $oneMonthInSeconds * 12,
                'numero_facture' => 'COTIS-2018-198',
            ],
            [
                'date_debut' => $dateDebutUserExpire,
                'type_personne' => MemberType::MemberCompany->value,
                'id_personne' => self::ID_PERSONNE_MORALE_MY_CORP,
                'montant' => 150,
                'date_fin' => $now + $oneMonthInSeconds * 12,
                'numero_facture' => 'COTIS-' . date('Y') . '-200',
            ],
            [
                'date_debut' => $dateDebutUserExpire,
                'type_personne' => MemberType::MemberPhysical->value,
                'id_personne' => self::ID_USER_PERSONNE_PHYSIQUE,
                'montant' => 25,
                'date_fin' => $now + $oneMonthInSeconds * 12,
                'numero_facture' => 'COTIS-' . date('Y') . '-' . (date('Hi') + 200),
            ],
            [
                'date_debut' => mktime(16, 10, 10, 1, 1, 2023),
                'type_personne' => MemberType::MemberPhysical->value,
                'id_personne' => self::ID_USER_PERSONNE_PHYSIQUE_FIXED_COTISATIONS,
                'montant' => 30,
                'date_fin' => mktime(16, 10, 10, 1, 1, 2024),
                'numero_facture' => 'COTIS-2023-1',
            ],
            [
                'date_debut' => mktime(16, 10, 10, 1, 1, 2024),
                'type_personne' => MemberType::MemberPhysical->value,
                'id_personne' => self::ID_USER_PERSONNE_PHYSIQUE_FIXED_COTISATIONS,
                'montant' => 30,
                'date_fin' => mktime(16, 10, 10, 1, 1, 2025),
                'numero_facture' => 'COTIS-2024-245',
            ],
            [
                'date_debut' => mktime(16, 10, 10, 1, 1, $year),
                'type_personne' => MemberType::MemberPhysical->value,
                'id_personne' => self::ID_USER_PERSONNE_PHYSIQUE_FIXED_COTISATIONS,
                'montant' => 30,
                'date_fin' => mktime(16, 10, 10, 1, 1, $year + 1),
                'numero_facture' => "COTIS-$year-245",
            ],
            [
                'date_debut' => mktime(16, 10, 10, 1, 2, 2023),
                'type_personne' => MemberType::MemberCompany->value,
                'id_personne' => self::ID_PERSONNE_MORALE_HELIOS_AEROSPACE,
                'montant' => 150,
                'date_fin' => mktime(16, 10, 10, 1, 2, 2024),
                'numero_facture' => 'COTIS-2023-2',
            ],
            [
                'date_debut' => mktime(16, 10, 10, 1, 2, 2024),
                'type_personne' => MemberType::MemberCompany->value,
                'id_personne' => self::ID_PERSONNE_MORALE_HELIOS_AEROSPACE,
                'montant' => 180,
                'date_fin' => mktime(16, 10, 10, 1, 2, 2025),
                'numero_facture' => 'COTIS-2024-249',
            ],
            [
                'date_debut' => mktime(16, 10, 10, 1, 2, $year),
                'type_personne' => MemberType::MemberCompany->value,
                'id_personne' => self::ID_PERSONNE_MORALE_HELIOS_AEROSPACE,
                'montant' => 180,
                'date_fin' => mktime(16, 10, 10, 1, 2, $year + 1),
                'numero_facture' => "COTIS-$year-249",
            ],
        ];

        $table = $this->table('afup_cotisations');

        $table->truncate();

        $table
            ->insert($data)
            ->save()
        ;
    }
}
