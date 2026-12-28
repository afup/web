<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use AppBundle\Association\Model\User;

final class EmailsDuCompte
{
    /**
     * @return list<string> Email principal et email Slack, en minuscules, sans doublon ni valeur vide
     */
    public static function lister(User $user): array
    {
        $emails = array_map(
            static fn(mixed $email): string => is_string($email) ? mb_strtolower(trim($email)) : '',
            [$user->getEmail(), $user->getAlternateEmail()],
        );

        return array_values(array_unique(array_filter($emails, static fn(string $email): bool => $email !== '')));
    }
}
