<?php

declare(strict_types=1);

namespace AppBundle\Controller\Event\Speaker;

use AppBundle\Controller\Event\EventActionHelper;
use AppBundle\Event\Entity\Repository\SpeakerRepository;
use AppBundle\SpeakerInfos\SpeakersExpensesStorage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class FilesAction
{
    public function __construct(
        private SpeakersExpensesStorage $speakersExpensesStorage,
        private SpeakerRepository $speakerRepository,
        private EventActionHelper $eventActionHelper,
    ) {}

    public function __invoke(Request $request): BinaryFileResponse
    {
        $event = $this->eventActionHelper->getEvent($request->attributes->get('eventSlug'));
        $speaker = $this->speakerRepository->find($request->attributes->getInt('speakerId'));
        if ($speaker === null || $speaker->eventId !== $event->getId()) {
            throw new NotFoundHttpException(sprintf('Event id (%d) not found', $event->getId()));
        }
        $files = $this->speakersExpensesStorage->getFiles($speaker);
        foreach ($files as $file) {
            if ($file['basename'] === $request->attributes->get('filename')) {
                $response = new BinaryFileResponse($file['path']);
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
        }

        throw new NotFoundHttpException(sprintf('File (%s) not found', $request->attributes->get('filename')));
    }
}
