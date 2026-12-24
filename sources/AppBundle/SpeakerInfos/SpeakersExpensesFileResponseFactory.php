<?php

declare(strict_types=1);

namespace AppBundle\SpeakerInfos;

use AppBundle\Event\Entity\Speaker;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Le contrôle d'accès reste à la charge des contrôleurs appelants.
 */
final readonly class SpeakersExpensesFileResponseFactory
{
    public function __construct(private SpeakersExpensesStorage $speakersExpensesStorage) {}

    public function create(Speaker $speaker, string $filename): BinaryFileResponse
    {
        foreach ($this->speakersExpensesStorage->getFiles($speaker) as $file) {
            if ($file['basename'] !== $filename) {
                continue;
            }

            // Ces fichiers peuvent contenir des coordonnées bancaires : pas de cache partagé
            $response = new BinaryFileResponse($file['path'], public: false);
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $contentType = SpeakersExpensesStorage::CONTENT_TYPES[strtolower(pathinfo($file['path'], PATHINFO_EXTENSION))] ?? null;
            if ($contentType !== null) {
                $response->headers->set('Content-Type', $contentType);
            } else {
                // Fichiers déposés avant que l'extension ne soit imposée : téléchargés, jamais affichés
                $response->headers->set('Content-Type', 'application/octet-stream');
                $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $file['basename'], 'document');
            }

            return $response;
        }

        throw new NotFoundHttpException(sprintf('File (%s) not found', $filename));
    }
}
