<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Catalogue de formation dans l'annuaire des entreprises : page formations de l'entreprise, domaines (tags)
 * administrés par l'AFUP et clics sur le lien vers la page formations.
 */
final class CreateCatalogueFormation extends AbstractMigration
{
    private const array TAGS = [
        'langage-php' => 'Langage PHP',
        'frameworks-php' => 'Frameworks PHP',
        'architecture-conception' => 'Architecture & conception',
        'cms-e-commerce' => 'CMS & e-commerce',
        'intelligence-artificielle' => 'Intelligence artificielle',
        'front-end-mobile' => 'Front-end & mobile',
        'devops-infrastructure' => 'DevOps & infrastructure',
        'donnees-recherche' => 'Données & recherche',
        'performance-monitoring' => 'Performance & monitoring',
        'qualite-tests' => 'Qualité & tests',
        'securite' => 'Sécurité',
    ];

    public function up(): void
    {
        $this->table('afup_personnes_morales')
            ->addColumn('formations_url', 'string', ['limit' => 255, 'null' => true])
            ->update();

        $this->table('afup_tag_formation')
            ->addColumn('libelle', 'string', ['limit' => 100, 'null' => false])
            // Fixé à la création : les liens partagés vers l'annuaire filtré survivent au renommage du tag.
            ->addColumn('slug', 'string', ['limit' => 100, 'null' => false])
            ->addIndex(['libelle'], ['unique' => true])
            ->addIndex(['slug'], ['unique' => true])
            ->create();

        $this->table('afup_personne_morale_tag_formation', ['id' => false, 'primary_key' => ['id_personne_morale', 'id_tag_formation']])
            // Même type que afup_personnes_morales.id, sinon la clé étrangère est refusée.
            ->addColumn('id_personne_morale', 'smallinteger', ['null' => false, 'signed' => false])
            ->addColumn('id_tag_formation', 'integer', ['null' => false, 'signed' => false])
            ->addForeignKey('id_personne_morale', 'afup_personnes_morales', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            // Supprimer un tag le retire de toutes les entreprises.
            ->addForeignKey('id_tag_formation', 'afup_tag_formation', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();

        $this->table('afup_formation_clic')
            ->addColumn('id_personne_morale', 'smallinteger', ['null' => false, 'signed' => false])
            ->addColumn('date', 'datetime', ['null' => false])
            ->addForeignKey('id_personne_morale', 'afup_personnes_morales', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->addIndex(['id_personne_morale', 'date'])
            ->create();

        $rows = [];
        foreach (self::TAGS as $slug => $libelle) {
            $rows[] = ['slug' => $slug, 'libelle' => $libelle];
        }
        $this->table('afup_tag_formation')->insert($rows)->saveData();
    }

    public function down(): void
    {
        $this->table('afup_formation_clic')->drop()->save();
        $this->table('afup_personne_morale_tag_formation')->drop()->save();
        $this->table('afup_tag_formation')->drop()->save();
        $this->table('afup_personnes_morales')->removeColumn('formations_url')->update();
    }
}
