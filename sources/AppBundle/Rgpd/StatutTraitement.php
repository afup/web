<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

/**
 * État d'un traitement fait après l'effacement en base (Mailchimp, photos, index de recherche).
 */
enum StatutTraitement: string
{
    /** Enregistré avant le traitement : reste en place s'il est interrompu. */
    case EnAttente = 'en_attente';
    case Fait = 'fait';
    case Echec = 'echec';
}
