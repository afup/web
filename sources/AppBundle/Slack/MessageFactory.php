<?php

declare(strict_types=1);

namespace AppBundle\Slack;

use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\Event\Entity\Repository\TalkToSpeakerRepository;
use AppBundle\Event\Entity\Vote;
use AppBundle\Event\Entity\Repository\TicketTypeRepository;
use AppBundle\Event\Model\Event;
use AppBundle\Event\Model\EventStats\SalesPilotage;
use AppBundle\Event\Model\Repository\EventStatsRepository;
use AppBundle\Event\Model\Repository\TalkRepository;
use AppBundle\Event\Model\Talk;
use AppBundle\AssembleeGenerale\Entity\Repository\PresenceRepository;
use AppBundle\Slack\Enum\MemberCheckReason;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webmozart\Assert\Assert;

class MessageFactory
{
    // URLs en dur : aucun framework.router.default_uri n'est configuré pour générer des URLs absolues depuis le CLI
    private const string SLACK_MEMBERS_CHECK_URL = 'https://afup.org/admin/slackmembers/check';
    private const string SLACK_MEMBERS_ADMIN_URL = 'https://afup-membres.slack.com/admin';

    /**
     * MessageFactory constructor.
     */
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function createMessageForVote(Vote $vote): Message
    {
        $attachment = new Attachment();
        $attachment
            ->setTitle('Nouveau vote sur le CFP')
            ->setTitleLink('https://afup.org/pages/administration/index.php?page=forum_vote_github')
            ->setFallback(sprintf(
                    'Nouveau vote sur la conférence "%s". Note: %s. Commentaire: %s',
                    $vote->talk?->getTitle() ?? '',
                    $vote->vote,
                    $vote->comment,
                ),
            )
            ->setColor('good')
            ->setMrkdwnIn(['text', 'fields'])
        ;

        $attachment
            ->addField(
                new Field()->setShort(false)->setTitle('Talk')->setValue($vote->talk?->getTitle() ?? ''),
            )
            ->addField(
                new Field()->setShort(false)->setTitle('Nouveau vote')->setValue(
                    str_repeat(':star:', $vote->vote),
                ),
            )
        ;
        if ($vote->comment !== null) {
            $attachment
                ->addField(
                    new Field()->setShort(false)->setTitle('Commentaire')->setValue($vote->comment),
                )
            ;
        }

        $message = new Message();
        $message
            ->setChannel('cfp-votes')
            ->addAttachment($attachment)
            ->setIconUrl('https://pbs.twimg.com/profile_images/600291061144145920/Lpf3TDQm_400x400.png')
            ->setUsername('CFP')
        ;

        return $message;
    }

    /**
     *
     * @return Message $message
     */
    public function createMessageForTalk(Talk $talk, Event $event): Message
    {
        $link = $this->urlGenerator->generate('admin_talk_list', ['id' => $event->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

        $attachment = new Attachment();
        $attachment
            ->setTitle('Nouvelle proposition sur le CFP - ' . $event->getTitle())
            ->setTitleLink($link)
            ->setFallback(sprintf(
                    'Nouvelle proposition intitulée "%s". Type %s - Public %s',
                    $talk->getTitle(),
                    $this->translator->trans($talk->getTypeTranslationKey()),
                    $this->translator->trans($talk->getSkillTranslationKey()),
                ),
            )
            ->setColor('good')
            ->setMrkdwnIn(['text', 'fields'])
        ;

        $attachment
            ->addField(
                new Field()->setShort(false)->setTitle('Talk')->setValue($talk->getTitle()),
            )
            ->addField(
                new Field()->setShort(false)->setTitle('Résumé')->setValue(substr($talk->getAbstract(), 0, 300)),
            )
            ->addField(
                new Field()->setShort(false)->setTitle('Accompagnement')->setValue($talk->getNeedsMentoring() ? "Oui" : "Non"),
            )
            ->addField(
                new Field()->setShort(true)->setTitle('Type')->setValue($this->translator->trans($talk->getTypeTranslationKey())),
            )
            ->addField(
                new Field()->setShort(true)->setTitle('Public')->setValue($this->translator->trans($talk->getSkillTranslationKey())),
            )
        ;

        $message = new Message();
        $message
            ->setChannel('cfp')
            ->addAttachment($attachment)
            ->setIconUrl('https://pbs.twimg.com/profile_images/600291061144145920/Lpf3TDQm_400x400.png')
            ->setUsername('CFP')
        ;

        return $message;
    }

    /**
     * @param list<array{reason: MemberCheckReason, ...}> $results
     */
    public function createMessageForMemberNotification(array $results): Message
    {
        $total = count($results);

        $fields = [];
        foreach (MemberCheckReason::cases() as $reason) {
            $count = count(array_filter($results, static fn(array $result): bool => $result['reason'] === $reason));
            $fields[] = [
                'type' => 'mrkdwn',
                'text' => sprintf("*%s*\n%d", $reason->label(), $count),
            ];
        }

        $message = new Message();
        $message
            ->setChannel('bureau')
            ->setIconUrl('https://pbs.twimg.com/profile_images/600291061144145920/Lpf3TDQm_400x400.png')
            ->setUsername('Slack membres')
            ->setText(sprintf('%d membre(s) Slack à traiter : %s', $total, self::SLACK_MEMBERS_CHECK_URL))
            ->addBlock([
                'type' => 'header',
                'text' => [
                    'type' => 'plain_text',
                    'text' => sprintf('🧹 %d membre(s) Slack à traiter', $total),
                    'emoji' => true,
                ],
            ])
            ->addBlock([
                'type' => 'context',
                'elements' => [
                    ['type' => 'mrkdwn', 'text' => 'Comptes présents sur le Slack membres sans adhésion AFUP valide'],
                ],
            ])
            ->addBlock([
                'type' => 'section',
                'fields' => $fields,
            ])
            ->addBlock([
                'type' => 'actions',
                'elements' => [
                    [
                        'type' => 'button',
                        'text' => ['type' => 'plain_text', 'text' => "Voir dans l'admin AFUP"],
                        'url' => self::SLACK_MEMBERS_CHECK_URL,
                        'action_id' => 'open_afup_admin',
                        'style' => 'primary',
                    ],
                    [
                        'type' => 'button',
                        'text' => ['type' => 'plain_text', 'text' => 'Gérer dans Slack Admin'],
                        'url' => self::SLACK_MEMBERS_ADMIN_URL,
                        'action_id' => 'open_slack_admin',
                    ],
                ],
            ])
        ;

        return $message;
    }

    public function createMessageForMemberNotificationError(string $error): Message
    {
        $attachment = new Attachment();
        $attachment
            ->setTitle('Vérification état slack membres : échec')
            ->setTitleLink('https://afup.org/admin/slackmembers/check')
            ->setColor('#FF0000')
            ->addField(
                new Field()->setShort(false)->setTitle('Erreur')->setValue($error),
            )
        ;

        $message = new Message();
        $message
            ->setChannel('bureau')
            ->setIconUrl('https://pbs.twimg.com/profile_images/600291061144145920/Lpf3TDQm_400x400.png')
            ->setUsername('Slack membres')
            ->addAttachment($attachment)
        ;

        return $message;
    }

    public function createMessageForGeneralMeeting(PresenceRepository $presenceRepository, UserRepository $userRepository, UrlGeneratorInterface $urlGenerator): Message
    {
        $latestDate = $presenceRepository->getLatestAttendanceDate();
        Assert::notNull($latestDate);
        $nombrePersonnesAJourDeCotisation = count($userRepository->getActiveMembers());

        $message = new Message();
        $message
            ->setChannel('bureau')
            ->setUsername('Assemblée Générale')
            ->setIconUrl('https://pbs.twimg.com/profile_images/600291061144145920/Lpf3TDQm_400x400.png')
        ;

        $attachment = new Attachment();
        $attachment
            ->setTitleLink($urlGenerator->generate('admin_members_general_meeting', [], UrlGeneratorInterface::ABSOLUTE_URL))
            ->addField(new Field()->setShort(true)->setTitle('Membres à jour de cotisation')
                ->setValue($nombrePersonnesAJourDeCotisation))
            ->addField(new Field()->setShort(true)->setTitle('Présences et pouvoirs')
                ->setValue($presenceRepository->countAttendeesAndPowers($latestDate)))
            ->addField(new Field()->setShort(true)->setTitle('Présences')
                ->setValue($presenceRepository->countAttendees($latestDate)))
            ->addField(new Field()->setShort(true)->setTitle('Quorum')
                ->setValue($presenceRepository->obtenirEcartQuorum($latestDate, $nombrePersonnesAJourDeCotisation)))
        ;
        $message->addAttachment($attachment);

        return $message;
    }

    public function createMessageForTicketStats(Event $event, EventStatsRepository $eventStatsRepository, TicketTypeRepository $ticketRepository, ?\DateTime $date = null): Message
    {
        $message = new Message();
        $message
            ->setChannel($event->isAfupDay() ? 'afupday' : 'pole-forum')
            ->setUsername($event->getTitle() . ' - Inscriptions')
            ->setIconUrl('https://pbs.twimg.com/profile_images/600291061144145920/Lpf3TDQm_400x400.png')
        ;

        if ($date instanceof \DateTime) {
            $eventStatsFiltered = $eventStatsRepository->getStats((int) $event->getId(), $date);

            $attachment = new Attachment();
            $attachment
                ->setTitle(sprintf('Liste des inscriptions depuis le %s : ', $date->format('d/m/Y H:i')))
            ;
            foreach ($eventStatsFiltered->ticketType->confirmed as $typeId => $value) {
                if (0 === $value) {
                    continue;
                }
                $ticketType = $ticketRepository->find($typeId);
                if ($ticketType === null) {
                    continue;
                }
                $attachment->addField(new Field()->setShort(true)->setTitle($ticketType->prettyName)->setValue($value));
            }

            $message->addAttachment($attachment);
        }

        $pilotage = $eventStatsRepository->getSalesPilotage($event);

        $attachment = new Attachment();
        $attachment
            ->setTitle('Pilotage des ventes')
            ->setTitleLink($this->urlGenerator->generate('admin_event_ticket_list', ['id' => $event->getId()], UrlGeneratorInterface::ABSOLUTE_URL))
            ->addField(new Field()->setShort(true)->setTitle('Billets vendus (payants)')
                ->setValue((string) $pilotage->paidTickets))
            ->addField(new Field()->setShort(true)->setTitle('Jours de vente restants')
                ->setValue((string) $pilotage->daysToEndOfSales))
            ->addField(new Field()->setShort(true)->setTitle('Taux de remplissage')
                ->setValue($this->formatFillRate($pilotage)))
            ->addField(new Field()->setShort(true)->setTitle('Comparaison N-1')
                ->setValue($this->formatPilotageComparison($pilotage)))
        ;

        $message->addAttachment($attachment);

        return $message;
    }

    private function formatFillRate(SalesPilotage $pilotage): string
    {
        $fillRate = $pilotage->getFillRate();
        if ($fillRate === null) {
            return '—';
        }

        return sprintf('%d %% (%d / %d)', $fillRate, $pilotage->paidTickets, $pilotage->seats);
    }

    private function formatPilotageComparison(SalesPilotage $pilotage): string
    {
        if ($pilotage->previousPaidTicketsAtSameStage === null) {
            return '—';
        }

        $detail = sprintf(
            '%d à ce stade · %d au total',
            $pilotage->previousPaidTicketsAtSameStage,
            $pilotage->previousPaidTicketsTotal,
        );
        if ($pilotage->previousEditionTitle !== null) {
            $detail .= sprintf(' (%s)', $pilotage->previousEditionTitle);
        }

        $evolution = $pilotage->getEvolutionRate();
        if ($evolution === null) {
            return $detail;
        }

        $trend = $evolution > 0 ? ':chart_with_upwards_trend:' : ($evolution < 0 ? ':chart_with_downwards_trend:' : ':arrow_right:');

        return sprintf('%s %+d %% — %s', $trend, $evolution, $detail);
    }


    public function createMessageForCfpStats(Event $event, TalkRepository $talkRepository, TalkToSpeakerRepository $talkToSpeakersRepository, \DateTime $currentDate, ?\DateTime $since = null): Message
    {
        $message = new Message();
        $message
            ->setChannel($event->isAfupDay() ? 'afupday' : 'pole-forum')
            ->setUsername('CFP')
            ->setIconUrl('https://pbs.twimg.com/profile_images/600291061144145920/Lpf3TDQm_400x400.png')
        ;

        if ($since instanceof \DateTime) {
            //Il n'y a pas les heures dans les dates de soumission en base
            $since = clone $since;
            $since->setTime(0, 0, 0);

            $fields = $this->prepareCfpStatsFields($talkRepository, $talkToSpeakersRepository, $event, $since);

            if ($fields !== []) {
                $attachment = new Attachment();
                $attachment
                    ->setTitle(sprintf('Réponses au CFP du %s depuis le %s : ', $event->getTitle(), $since->format('d/m/Y H:i')))
                ;

                foreach ($fields as $field) {
                    $attachment->addField($field);
                }

                $message->addAttachment($attachment);
            }
        }

        $link = $this->urlGenerator->generate(name: 'admin_talk_list', referenceType: UrlGeneratorInterface::ABSOLUTE_URL);

        $attachment = new Attachment();
        $attachment
            ->setTitle(sprintf('Total des réponses au CFP du %s', $event->getTitle()))
            ->setTitleLink($link)
        ;

        foreach ($this->prepareCfpStatsFields($talkRepository, $talkToSpeakersRepository, $event) as $field) {
            $attachment->addField($field);
        }

        $message->addAttachment($attachment);

        $diff = $event->getDateEndCallForPapers()->diff($currentDate)->format("%a");

        $attachment = new Attachment();
        $attachment->setTitle(sprintf('Il reste %s jours avant la fin du CFP.', $diff));
        $message->addAttachment($attachment);

        return $message;
    }

    /**
     * @return Field[]
     */
    private function prepareCfpStatsFields(TalkRepository $talkRepository, TalkToSpeakerRepository $talkToSpeakersRepository, Event $event, ?\DateTime $since = null): array
    {
        $infos = [
            'Nombre de talks' => $talkRepository->getNumberOfTalksByEvent($event, $since)['talks'],
            'Nombre de speakers' => $talkToSpeakersRepository->getNumberOfSpeakers($event, $since),
        ];

        $fields = [];
        foreach ($infos as $title => $value) {
            $fields[] = new Field()->setShort(true)->setTitle($title)->setValue($value);
        }

        return $fields;
    }
}
