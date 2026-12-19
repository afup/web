<?php

declare(strict_types=1);

namespace AppBundle\Association\Enum;

/**
 * Provenance d'une ligne de l'historique des rattachements entreprise.
 */
enum OrigineRattachement: string
{
    // Écrite par le tracker au fil des modifications.
    case Suivi = 'suivi';

    // Reconstituée une seule fois à partir des traces historiques : les dates sont estimées.
    case Reconstitue = 'reconstitue';
}
