<?php

declare(strict_types=1);

use AppBundle\Association\Enum\AvantageSponsoring;
use AppBundle\Association\Enum\NiveauSponsoring;
use Phinx\Seed\AbstractSeed;

/**
 * Sponsorings des entreprises : Helios sponsor Or en ce moment, avec une partie de ses avantages utilisée, MyCorp ancien sponsor Argent.
 */
class SponsoringsAnnuels extends AbstractSeed
{
    #[\Override]
    public function getDependencies(): array
    {
        return ['Users'];
    }

    public function run(): void
    {
        $sponsorings = [
            1 => [Users::ID_PERSONNE_MORALE_HELIOS_AEROSPACE, '-1 month', '+11 months', NiveauSponsoring::Or, [
                AvantageSponsoring::AdhesionEntreprise->value => 2,
                AvantageSponsoring::AnnonceSignature->value => 1,
                AvantageSponsoring::NotreSponsorPresente->value => 1,
            ]],
            2 => [Users::ID_PERSONNE_MORALE_MY_CORP, '-2 years', '-1 year', NiveauSponsoring::Argent, []],
        ];

        foreach ($sponsorings as $id => [$entreprise, $debut, $fin, $niveau, $avantagesUtilises]) {
            $this->table('afup_sponsoring_annuel')->insert([
                'id' => $id,
                'id_personne_morale' => $entreprise,
                'date_debut' => date('Y-m-d', strtotime($debut)),
                'date_fin' => date('Y-m-d', strtotime($fin)),
                'niveau' => $niveau->value,
            ])->save();

            // Avantages figés à partir de la grille du niveau, comme à la création depuis l'admin.
            foreach ($niveau->getAvantagesPrevus() as $position => $avantagePrevu) {
                $avantage = $avantagePrevu->avantage;
                $this->table('afup_sponsoring_annuel_avantage')->insert([
                    'id_sponsoring_annuel' => $id,
                    'code' => $avantage->value,
                    'libelle' => $avantage->label(),
                    'rubrique' => $avantage->getRubrique(),
                    'quantifiable' => (int) $avantage->isQuantifiable(),
                    'inclus_d_office' => (int) $avantage->isInclusDOffice(),
                    'quantite_prevue' => $avantagePrevu->quantite,
                    'quantite_utilisee' => $avantagesUtilises[$avantage->value] ?? 0,
                    'position' => $position,
                ])->save();
            }
        }
    }
}
