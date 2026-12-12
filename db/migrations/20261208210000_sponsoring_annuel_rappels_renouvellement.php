<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Date d'envoi de chaque rappel de renouvellement d'un sponsoring annuel : un rappel n'est envoyé qu'une fois.
 */
final class SponsoringAnnuelRappelsRenouvellement extends AbstractMigration
{
    public function change(): void
    {
        $this->table('afup_sponsoring_annuel')
            ->addColumn('rappel_j45_envoye_le', 'datetime', ['null' => true])
            ->addColumn('rappel_j20_envoye_le', 'datetime', ['null' => true])
            ->update();
    }
}
