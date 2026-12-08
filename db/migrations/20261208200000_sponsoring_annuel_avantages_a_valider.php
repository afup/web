<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Sponsorings déjà créés : la page sponsors, le logo de la page d'accueil et celui de la bannière YouTube ne sont plus
 * inclus d'office mais validés en admin, et la présence dans l'annuaire suit le profil public de l'entreprise.
 * Ces avantages repassent « à faire ».
 */
final class SponsoringAnnuelAvantagesAValider extends AbstractMigration
{
    private const string CODES = "'presence_annuaire', 'page_sponsors', 'logo_page_accueil', 'logo_banniere_youtube'";

    public function up(): void
    {
        $this->execute('UPDATE afup_sponsoring_annuel_avantage SET inclus_d_office = 0, quantite_utilisee = 0 WHERE code IN (' . self::CODES . ')');
    }

    public function down(): void
    {
        $this->execute('UPDATE afup_sponsoring_annuel_avantage SET inclus_d_office = 1 WHERE code IN (' . self::CODES . ')');
    }
}
