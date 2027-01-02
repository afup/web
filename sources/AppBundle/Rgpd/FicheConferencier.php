<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

/**
 * Fiche de conférencier à montrer avant de confirmer un effacement. Contient un nom : ne va pas dans le registre.
 */
final readonly class FicheConferencier
{
    public function __construct(
        public int $id,
        public string $nom,
        public string $email,
        public string $evenement,
        public bool $aEffacer,
    ) {}
}
