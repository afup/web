<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

/**
 * Helios Aerospace propose des formations, avec quelques clics. Les tags viennent de la migration du catalogue de formation.
 */
class FormationsEntreprises extends AbstractSeed
{
    #[\Override]
    public function getDependencies(): array
    {
        return ['Users'];
    }

    public function run(): void
    {
        $this->execute(sprintf(
            "UPDATE afup_personnes_morales SET formations_url = 'https://formations.helios-aerospace.example/' WHERE id = %d",
            Users::ID_PERSONNE_MORALE_HELIOS_AEROSPACE,
        ));

        foreach (['frameworks-php', 'qualite-tests'] as $slug) {
            $this->execute(sprintf(
                "INSERT INTO afup_personne_morale_tag_formation (id_personne_morale, id_tag_formation) SELECT %d, id FROM afup_tag_formation WHERE slug = '%s'",
                Users::ID_PERSONNE_MORALE_HELIOS_AEROSPACE,
                $slug,
            ));
        }

        $clics = [];
        foreach (['-40 days', '-3 days', '-1 day'] as $date) {
            $clics[] = [
                'id_personne_morale' => Users::ID_PERSONNE_MORALE_HELIOS_AEROSPACE,
                'date' => date('Y-m-d H:i:s', strtotime($date)),
            ];
        }
        $this->table('afup_formation_clic')->insert($clics)->save();
    }
}
