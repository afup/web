<?php

declare(strict_types=1);

namespace AppBundle\Association\Enum;

/**
 * Rappels envoyés avant la fin d'un sponsoring annuel quand aucun sponsoring n'est prévu après lui.
 * La valeur est le nombre de jours restants, le jour même et le dernier jour compris, à partir duquel le rappel s'applique.
 */
enum RappelRenouvellement: int
{
    case J45 = 45;
    case J20 = 20;

    /**
     * Rappel qui s'applique pour le nombre de jours restants donné : le plus urgent l'emporte.
     */
    public static function pourJoursRestants(int $joursRestants): ?self
    {
        foreach ([self::J20, self::J45] as $rappel) {
            if ($joursRestants <= $rappel->value) {
                return $rappel;
            }
        }

        return null;
    }

    /**
     * Type du composant Alert de l'espace membre.
     */
    public function getTypeAlerte(): string
    {
        return match ($this) {
            self::J45 => 'warning',
            self::J20 => 'error',
        };
    }
}
