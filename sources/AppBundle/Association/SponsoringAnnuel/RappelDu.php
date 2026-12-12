<?php

declare(strict_types=1);

namespace AppBundle\Association\SponsoringAnnuel;

use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Enum\RappelRenouvellement;

/**
 * Rappel de renouvellement à envoyer pour un sponsoring, et s'il a bien été envoyé.
 */
final readonly class RappelDu
{
    /**
     * @param list<string> $destinataires
     */
    public function __construct(
        public SponsoringAnnuel $sponsoring,
        public RappelRenouvellement $rappel,
        public array $destinataires,
        public bool $envoye,
    ) {}
}
