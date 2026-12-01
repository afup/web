<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CleanNearestOfficeAucune extends AbstractMigration
{
    public function up(): void
    {
        // Le formulaire des coordonnées enregistrait le libellé « -Aucune- » au lieu d'une valeur vide.
        $this->execute("UPDATE afup_personnes_physiques SET nearest_office = NULL WHERE nearest_office IN ('-Aucune-', '')");
    }

    public function down(): void {}
}
