<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Event;

use AppBundle\Event\Entity\Repository\SpeakerRepository;
use AppBundle\SpeakerInfos\SpeakersExpensesFileResponseFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_EVENT_READER')]
final readonly class SpeakersExpensesFileAction
{
    public function __construct(
        private SpeakerRepository $speakerRepository,
        private SpeakersExpensesFileResponseFactory $fileResponseFactory,
    ) {}

    public function __invoke(int $speakerId, string $filename): BinaryFileResponse
    {
        $speaker = $this->speakerRepository->find($speakerId)
            ?? throw new NotFoundHttpException('Speaker non trouvé');

        return $this->fileResponseFactory->create($speaker, $filename);
    }
}
