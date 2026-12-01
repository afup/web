<?php

declare(strict_types=1);

namespace AppBundle\Slack\Enum;

enum MemberCheckReason: string
{
    /** Adhésion terminée depuis plus de UsersChecker::SUBSCRIPTION_DELAY */
    case Expired = 'expired';
    /** Compte AFUP trouvé mais aucune adhésion */
    case NoSubscription = 'no_subscription';
    /** Adresse Slack introuvable dans la base AFUP */
    case NotFound = 'not_found';

    public function label(): string
    {
        return match ($this) {
            self::Expired => 'Cotisation expirée (> 15 j)',
            self::NoSubscription => 'Sans cotisation',
            self::NotFound => 'Inconnus dans la base AFUP',
        };
    }
}
