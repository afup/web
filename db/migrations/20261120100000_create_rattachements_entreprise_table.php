<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRattachementsEntrepriseTable extends AbstractMigration
{
    public function up(): void
    {
        $this
            ->table('afup_personnes_physiques_rattachements')
            ->addColumn('id_personne_physique', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('id_personne_morale', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('date_debut', 'datetime', ['null' => false])
            ->addColumn('date_fin', 'datetime', ['null' => true])
            ->addColumn('origine', 'string', ['limit' => 20, 'null' => false, 'default' => 'suivi'])
            ->addIndex(['id_personne_physique'])
            ->addIndex(['id_personne_morale'])
            ->create()
        ;
    }

    public function down(): void
    {
        $this->table('afup_personnes_physiques_rattachements')->drop()->save();
    }
}
