<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddSlackNotifiedAtToMeetup extends AbstractMigration
{
    public function up(): void
    {
        $this
            ->table('afup_meetup')
            ->addColumn('slack_notified_at', 'datetime', [
                'null' => true,
                'default' => null,
            ])
            ->update()
        ;

        // Les meetups déjà importés sont considérés comme annoncés, pour ne pas inonder
        // les canaux des antennes au premier passage de la commande.
        $this->execute('UPDATE afup_meetup SET slack_notified_at = NOW()');
    }

    public function down(): void
    {
        $this
            ->table('afup_meetup')
            ->removeColumn('slack_notified_at')
            ->update()
        ;
    }
}
