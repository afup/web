<?php

declare(strict_types=1);

namespace AppBundle\Controller\Event\Speaker;

use AppBundle\CFP\SpeakerFactory;
use AppBundle\Controller\Event\EventActionHelper;
use AppBundle\Event\Entity\Repository\SpeakerRepository;
use AppBundle\SpeakerInfos\SpeakersExpensesFileResponseFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class FilesAction
{
    public function __construct(
        private SpeakersExpensesFileResponseFactory $fileResponseFactory,
        private SpeakerRepository $speakerRepository,
        private EventActionHelper $eventActionHelper,
        private SpeakerFactory $speakerFactory,
    ) {}

    public function __invoke(Request $request): BinaryFileResponse
    {
        $event = $this->eventActionHelper->getEvent($request->attributes->get('eventSlug'));
        $speaker = $this->speakerRepository->find($request->attributes->getInt('speakerId'));
        if ($speaker === null || $speaker->eventId !== $event->getId()) {
            throw new NotFoundHttpException(sprintf('Event id (%d) not found', $event->getId()));
        }

        // Un conférencier n'accède qu'à ses propres justificatifs.
        // L'administration passe par la route admin_event_speakers_expenses_file.
        if ($this->speakerFactory->findSpeaker($event)?->id !== $speaker->id) {
            throw new AccessDeniedHttpException('Vous ne pouvez pas consulter les justificatifs de ce conférencier.');
        }

        return $this->fileResponseFactory->create($speaker, $request->attributes->getString('filename'));
    }
}
