<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class EffacementRgpd extends AbstractMigration
{
    public function change(): void
    {
        $this->table('afup_personnes_physiques')
            ->addColumn('supprime_le', 'datetime', ['null' => true, 'default' => null])
            ->update();

        // Destinataire figé lors de l'effacement du compte : les factures passées restent générables.
        $this->table('afup_cotisations')
            ->addColumn('destinataire_facture', 'json', ['null' => true, 'default' => null])
            ->update();

        // Personne inscrite, figée lors de l'effacement : la facture d'un évènement la cite.
        $this->table('afup_inscription_forum')
            ->addColumn('nom_facture', 'string', ['limit' => 100, 'null' => true, 'default' => null])
            ->update();

        // Facture d'une personne effacée : son identité est à purger à la fin de la durée légale.
        $this->table('afup_facturation_forum')
            ->addColumn('identite_a_purger', 'boolean', ['null' => false, 'default' => false])
            ->update();

        // Pas de clé étrangère : le registre doit survivre à la suppression d'un compte d'administrateur.
        $this->table('afup_rgpd_effacement')
            ->addColumn('id_personne_physique', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('date_demande', 'date', ['null' => false])
            ->addColumn('date_effacement', 'datetime', ['null' => false])
            ->addColumn('id_administrateur', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('bilan', 'json', ['null' => false])
            ->addIndex('id_personne_physique', ['unique' => true])
            ->create();
    }
}
