<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateSponsoringAnnuel extends AbstractMigration
{
    public function change(): void
    {
        $this->table('afup_sponsoring_annuel')
            // Même type que afup_personnes_morales.id, sinon la clé étrangère est refusée.
            ->addColumn('id_personne_morale', 'smallinteger', ['null' => false, 'signed' => false])
            ->addColumn('date_debut', 'date', ['null' => false])
            ->addColumn('date_fin', 'date', ['null' => false])
            ->addColumn('niveau', 'string', ['limit' => 10, 'null' => false])
            ->addForeignKey('id_personne_morale', 'afup_personnes_morales', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->addIndex(['date_debut', 'date_fin'])
            ->create();

        // Avantages figés à la création à partir de la grille du niveau : l'historique ne dépend pas de la grille en vigueur.
        $this->table('afup_sponsoring_annuel_avantage')
            ->addColumn('id_sponsoring_annuel', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('code', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('libelle', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('rubrique', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('quantifiable', 'boolean', ['null' => false])
            ->addColumn('inclus_d_office', 'boolean', ['null' => false])
            ->addColumn('quantite_prevue', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('quantite_utilisee', 'integer', ['null' => false, 'signed' => false, 'default' => 0])
            ->addColumn('position', 'integer', ['null' => false, 'signed' => false])
            ->addForeignKey('id_sponsoring_annuel', 'afup_sponsoring_annuel', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->addIndex(['id_sponsoring_annuel', 'code'], ['unique' => true, 'name' => 'sponsoring_code'])
            ->create();
    }
}
