<?php

declare(strict_types=1);

namespace AppBundle\Event\Speaker;

use AppBundle\Event\Entity\Planning;
use AppBundle\Event\Entity\Repository\PlanningRepository;
use AppBundle\Event\Model\Event;
use AppBundle\Event\Entity\Repository\SpeakerRepository;
use AppBundle\Event\Model\Repository\TalkRepository;
use AppBundle\Event\Entity\Room;
use AppBundle\Event\Entity\Speaker;
use AppBundle\Event\Model\Talk;
use AppBundle\SpeakerInfos\Form\HotelReservationType;
use AppBundle\SpeakerInfos\Form\SpeakersContactType;
use AppBundle\SpeakerInfos\Form\SpeakersDinerType;
use AppBundle\SpeakerInfos\Form\SpeakersExpensesType;
use AppBundle\SpeakerInfos\Form\SpeakersMicrophoneType;
use AppBundle\SpeakerInfos\Form\TravelSponsorType;
use AppBundle\SpeakerInfos\SpeakersExpensesStorage;
use DateTime;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class SpeakerPage extends AbstractController
{
    public function __construct(
        private readonly TalkRepository $talkRepository,
        private readonly PlanningRepository $planningRepository,
        private readonly SpeakerRepository $speakerRepository,
        private readonly SpeakersExpensesStorage $speakersExpensesStorage,
    ) {}

    /**
     * La route des justificatifs dépend de l'appelant : l'espace conférencier et l'administration
     * n'ont pas la même authentification.
     *
     * @param array<string, int|string|null> $expensesFileRouteParams paramètres de la route, hors « filename »
     */
    public function handleRequest(
        Request $request,
        Event $event,
        Speaker $speaker,
        string $expensesFileRoute,
        array $expensesFileRouteParams,
    ): Response {
        $talks = array_filter(
            iterator_to_array($this->talkRepository->getTalksBySpeaker($event, $speaker->id)),
            static fn(Talk $talk): bool => $talk->getScheduled(),
        );

        $now = new DateTime('now');

        $speakersContactDefaults = [
            'phone_number' => $speaker->phoneNumber,
        ];
        $speakersContactType = $this->createForm(SpeakersContactType::class, $speakersContactDefaults);
        $speakersContactType->handleRequest($request);
        if ($speakersContactType->isSubmitted() && $speakersContactType->isValid()) {
            $phoneNumber = $speakersContactType->getData()['phone_number'];
            $speaker->phoneNumber = is_string($phoneNumber) ? $phoneNumber : null;
            $this->speakerRepository->save($speaker);
            $this->addFlash('notice', 'Informations de contact enregistrées');

            return $this->redirectFromRequest($request);
        }

        $shouldDisplayMicrophoneForm = (bool) $event->getMicTypeEnabled();

        $speakersMicrophoneType = $this->createForm(SpeakersMicrophoneType::class, ['type' => $speaker->micType]);
        $speakersMicrophoneType->handleRequest($request);
        if ($shouldDisplayMicrophoneForm && $speakersMicrophoneType->isSubmitted() && $speakersMicrophoneType->isValid()) {
            $micType = $speakersMicrophoneType->getData()['type'];
            $speaker->micType = $micType instanceof MicrophoneType ? $micType : null;
            $this->speakerRepository->save($speaker);
            $this->addFlash('notice', 'Préférence de microphone enregistrée');

            return $this->redirectFromRequest($request);
        }

        $speakersDinerDefaults = [
            'will_attend' => $speaker->willAttendSpeakersDiner,
            'has_special_diet' => $speaker->hasSpecialDiet,
            'special_diet_description' => $speaker->specialDietDescription,
        ];
        $speakersDinerType = $this->createForm(SpeakersDinerType::class, $speakersDinerDefaults);
        $speakersDinerType->handleRequest($request);

        $shouldDisplaySpeakersDinerForm = $event->getSpeakersDinerEnabled() && $event->getDateEndSpeakersDinerInfosCollection() > $now;

        if ($shouldDisplaySpeakersDinerForm && $speakersDinerType->isSubmitted() && $speakersDinerType->isValid()) {
            $speakersDinerData = $speakersDinerType->getData();
            $speaker->willAttendSpeakersDiner = $speakersDinerData['will_attend'] === 1;
            $speaker->hasSpecialDiet = $speakersDinerData['has_special_diet'] === 1;
            $specialDietDescription = $speakersDinerData['special_diet_description'];
            $speaker->specialDietDescription = is_string($specialDietDescription) ? $specialDietDescription : null;
            $this->speakerRepository->save($speaker);
            $this->addFlash('notice', 'Informations sur votre venue au restaurant des speakers enregistrées');

            return $this->redirectFromRequest($request);
        }

        $nights = $speaker->getHotelNightsArray();

        if ($speaker->hasNoHotelNight()) {
            $nights[] = HotelReservationType::NIGHT_NONE;
        }

        if ($speaker->hasHostingSponsor) {
            $nights[] = HotelReservationType::NIGHT_TRAVEL_SPONSOR;
        }

        $hotelReservationDefaults = [
            'nights' => $nights,
        ];

        $hotelReservationType = $this->createForm(HotelReservationType::class, $hotelReservationDefaults, ['event' => $event]);
        $hotelReservationType->handleRequest($request);

        $shouldDisplayHotelReservationForm = $event->getAccomodationEnabled() && $event->getDateEndHotelInfosCollection() > $now;

        if ($shouldDisplayHotelReservationForm && $hotelReservationType->isSubmitted() && $hotelReservationType->isValid()) {
            $hotelReservationData = $hotelReservationType->getData();
            if (is_array($hotelReservationData['nights'])) {
                $hasHostingSponsor = false;
                $nights = [];

                foreach ($hotelReservationData['nights'] as $value) {
                    if ($value === HotelReservationType::NIGHT_TRAVEL_SPONSOR) {
                        $hasHostingSponsor = true;

                        continue;
                    }

                    if ($value === HotelReservationType::NIGHT_NONE || !is_string($value)) {
                        continue;
                    }

                    $nights[] = $value;
                }

                $speaker->hasHostingSponsor = $hasHostingSponsor;
                $speaker->setHotelNightsArray($nights);
            }

            $this->speakerRepository->save($speaker);
            $this->addFlash('notice', "Informations sur votre venue à l'hôtel enregistrées");

            return $this->redirectFromRequest($request);
        }

        $speakersExpensesType = $this->createForm(SpeakersExpensesType::class);
        $speakersExpensesType->handleRequest($request);
        if ($speakersExpensesType->isSubmitted() && $speakersExpensesType->isValid()) {
            $speakersExpensesData = $speakersExpensesType->getData();
            foreach ($speakersExpensesData['files'] as $file) {
                $this->speakersExpensesStorage->store($file, $speaker);
            }
            $this->addFlash('notice', 'Fichiers ajoutés');

            return $this->redirectFromRequest($request);
        }

        $travelSponsorType = $this->createForm(TravelSponsorType::class, TravelSponsorType::buildDefaultFromSpeaker($speaker));
        $travelSponsorType->handleRequest($request);
        if ($travelSponsorType->isSubmitted() && $travelSponsorType->isValid()) {
            $travelSponsorData = $travelSponsorType->getData();

            $speaker->travelRefundNeeded = !in_array(TravelSponsorType::OPTION_NOT_NEEDED, $travelSponsorData['choices'], true);
            $speaker->travelRefundSponsored = in_array(TravelSponsorType::OPTION_SPONSORED, $travelSponsorData['choices'], true);

            $this->speakerRepository->save($speaker);
            $this->addFlash('notice', "Informations sur vos transports enregistrées");

            return $this->redirectFromRequest($request);
        }

        if ($request->query->has('delete_file')) {
            $this->speakersExpensesStorage->delete($request->query->getString('delete_file'), $speaker);
            $request->query->remove('delete_file');

            return $this->redirectFromRequest($request);
        }

        $eventCfp = $event->getCFP();
        $description = $eventCfp['speaker_management_fr'] ?? '';
        if ($request->getLocale() === 'en') {
            $description = $eventCfp['speaker_management_en'] ?? $description;
        }

        return $this->render('event/speaker/page.html.twig', [
            'event' => $event,
            'description' => $description,
            'talks_infos' => $this->addTalkInfos($event, $talks),
            'speaker' => $speaker,
            'should_display_microphone_form' => $shouldDisplayMicrophoneForm,
            'should_display_speakers_diner_form' => $shouldDisplaySpeakersDinerForm,
            'should_display_hotel_reservation_form' => $shouldDisplayHotelReservationForm,
            'speakers_expenses_form' => $speakersExpensesType->createView(),
            'speakers_expenses_files' => $this->speakersExpensesStorage->getFiles($speaker),
            'expenses_file_route' => $expensesFileRoute,
            'expenses_file_route_params' => $expensesFileRouteParams,
            'travel_sponsor_form' => $travelSponsorType->createView(),
            'speakers_diner_form' => $speakersDinerType->createView(),
            'hotel_reservation_form' => $hotelReservationType->createView(),
            'speakers_contact_form' => $speakersContactType->createView(),
            'speakers_microphone_form' => $speakersMicrophoneType->createView(),
            'day_before_event' => DateTimeImmutable::createFromMutable($event->getDateStart())->modify('- 1 day'),
        ]);
    }

    /**
     * @param Talk[] $talks
     *
     * @return array<array{talk: Talk, room: ?Room, planning: ?Planning}>
     */
    protected function addTalkInfos(Event $event, array $talks): array
    {
        $talkAggregates = $this->planningRepository->enrichTalkAggregates(
            $this->talkRepository->getByEventWithSpeakers($event, false),
        );
        $allTalksById = [];
        foreach ($talkAggregates as $talkAggregate) {
            $talkId = $talkAggregate->talk->getId();
            if ($talkId === null) {
                continue;
            }
            $allTalksById[$talkId] = [
                'talk' => $talkAggregate->talk,
                'room' => $talkAggregate->room,
                'planning' => $talkAggregate->planning,
            ];
        }

        $speakerTalks = [];
        foreach ($talks as $talk) {
            $talkId = $talk->getId();
            if ($talkId === null || !array_key_exists($talkId, $allTalksById)) {
                continue;
            }
            $speakerTalks[] = $allTalksById[$talkId];
        }

        return $speakerTalks;
    }

    private function redirectFromRequest(Request $request): RedirectResponse
    {
        $params = array_merge($request->attributes->get('_route_params'), $request->query->all());
        return $this->redirectToRoute($request->attributes->get('_route'), $params);
    }
}
