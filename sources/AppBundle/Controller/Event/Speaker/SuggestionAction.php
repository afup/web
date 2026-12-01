<?php

declare(strict_types=1);

namespace AppBundle\Controller\Event\Speaker;

use AppBundle\Controller\Event\EventActionHelper;
use AppBundle\Email\Mailer\Mailer;
use AppBundle\Email\Mailer\MailUserFactory;
use AppBundle\Event\Form\SpeakerSuggestionType;
use AppBundle\Event\Model\Event;
use AppBundle\Event\Entity\Repository\SpeakerSuggestionRepository;
use AppBundle\Event\Entity\SpeakerSuggestion;
use AppBundle\Security\Authentication;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class SuggestionAction extends AbstractController
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly EventActionHelper $eventActionHelper,
        private readonly SpeakerSuggestionRepository $speakerSuggestionRepository,
        private readonly Authentication $authentication,
    ) {}

    public function __invoke(Request $request, string $eventSlug): Response
    {
        $event = $this->eventActionHelper->getEvent($eventSlug);

        if (!$event->isCfpOpen()) {
            return $this->render('event/cfp/closed.html.twig', [
                'event' => $event,
            ]);
        }

        $form = $this->createForm(SpeakerSuggestionType::class, $this->suggesterData());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $speakerSuggestion = $this->createSpeakerSuggestion($event, $form->getData());

            $this->speakerSuggestionRepository
                ->save($speakerSuggestion)
            ;

            $this->sendMail($event, $speakerSuggestion);

            $this->addFlash('success', 'Merci pour votre suggestion');

            return new RedirectResponse($this->generateUrl('speaker-suggestion', ['eventSlug' => $event->getPath()]));
        }

        return $this->render(
            'event/speaker-suggestion/index.html.twig',
            [
                'form' => $form->createView(),
                'event' => $event,
            ],
        );
    }

    /**
     * Préremplit l'email et le nom de la personne qui suggère quand elle est connectée avec son compte AFUP.
     *
     * @return array{suggester_email?: string, suggester_name?: string}
     */
    private function suggesterData(): array
    {
        $user = $this->authentication->getAfupUserOrNull();

        if ($user === null) {
            return [];
        }

        return [
            'suggester_email' => $user->getEmail(),
            'suggester_name' => $user->getLabel(),
        ];
    }

    private function createSpeakerSuggestion(Event $event, array $data): SpeakerSuggestion
    {
        $speakerSuggestion = new SpeakerSuggestion();
        $speakerSuggestion->eventId = $event->getId();
        $speakerSuggestion->suggesterEmail = $data['suggester_email'];
        $speakerSuggestion->suggesterName = $data['suggester_name'];
        $speakerSuggestion->speakerName = $data['speaker_name'];
        $speakerSuggestion->comment = $data['comment'];
        $speakerSuggestion->createdAt = new \DateTimeImmutable('now');

        return $speakerSuggestion;
    }

    private function sendMail(Event $event, SpeakerSuggestion $speakerSuggestion): void
    {
        $subject = sprintf('%s - Nouvelle suggestion de speaker', $event->getTitle());

        $content = $this->renderView(
            'event/speaker-suggestion/mail.txt.twig',
            [
                'event' => $event,
                'speaker_suggestion' => $speakerSuggestion,
            ],
        );

        $this->mailer->sendSimpleMessage($subject, $content, MailUserFactory::conferences());
    }
}
