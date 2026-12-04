<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddSlackNotifiedAtToSiteArticle extends AbstractMigration
{
    public function up(): void
    {
        $this
            ->table('afup_site_article')
            ->addColumn('slack_notified_at', 'datetime', [
                'null' => true,
                'default' => null,
            ])
            ->update()
        ;

        // Les articles existants sont considérés comme annoncés, pour ne pas inonder
        // le canal général au premier passage de la commande.
        $this->execute('UPDATE afup_site_article SET slack_notified_at = NOW()');
    }

    public function down(): void
    {
        $this
            ->table('afup_site_article')
            ->removeColumn('slack_notified_at')
            ->update()
        ;
    }
}
