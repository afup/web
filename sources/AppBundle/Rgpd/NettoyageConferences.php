<?php

declare(strict_types=1);

namespace AppBundle\Rgpd;

use AppBundle\CFP\PhotoStorage;
use AppBundle\Indexation\Talks\Runner;
use Psr\Log\LoggerInterface;

/**
 * Retire une personne de ce qui est public hors de la base : ses photos et l'index de recherche des conférences.
 */
final readonly class NettoyageConferences
{
    public const string PHOTOS = 'photos';
    public const string INDEX = 'index';

    public function __construct(
        private PhotoStorage $photoStorage,
        private Runner $indexation,
        private LoggerInterface $logger,
    ) {}

    /**
     * @param array<int, int> $conferenciers Id de l'évènement par id de fiche
     *
     * @return array<string, string> Statut (valeur de StatutTraitement) par traitement
     */
    public function nettoyer(array $conferenciers): array
    {
        if ($conferenciers === []) {
            return [];
        }

        return [
            self::PHOTOS => $this->executer(self::PHOTOS, function () use ($conferenciers): void {
                foreach ($conferenciers as $id => $idEvenement) {
                    $this->photoStorage->delete($id, $idEvenement);
                }
            })->value,
            // L'index est reconstruit en entier : aucune tâche planifiée ne le fait pour les conférences
            self::INDEX => $this->executer(self::INDEX, $this->indexation->run(...))->value,
        ];
    }

    /**
     * @param array<int, int> $conferenciers
     *
     * @return array<string, string>
     */
    public static function statutsEnAttente(array $conferenciers): array
    {
        return $conferenciers === [] ? [] : [
            self::PHOTOS => StatutTraitement::EnAttente->value,
            self::INDEX => StatutTraitement::EnAttente->value,
        ];
    }

    private function executer(string $nom, \Closure $traitement): StatutTraitement
    {
        try {
            $traitement();
        } catch (\Throwable $e) {
            $this->logger->error('Effacement RGPD : échec du nettoyage des conférences', [
                'traitement' => $nom,
                'exception' => $e::class,
                'code' => $e->getCode(),
            ]);

            return StatutTraitement::Echec;
        }

        return StatutTraitement::Fait;
    }
}
