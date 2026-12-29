<?php

declare(strict_types=1);

namespace AppBundle\Command;

use AppBundle\Antennes\Entity\Antenne;
use AppBundle\Antennes\Entity\Repository\AntenneRepository;
use AppBundle\Antennes\NewMeetupNotifier;
use AppBundle\Event\Entity\Repository\MeetupRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Annonce sur le canal Slack Membres de leur antenne les meetups à venir qui ne l'ont pas encore été.
 * Un meetup dont l'annonce a échoué est retenté à chaque exécution tant qu'il n'est pas passé.
 */
class MeetupSlackNotificationCommand extends Command
{
    use ClockAwareTrait;
    use LockableTrait;

    public function __construct(
        private readonly MeetupRepository $meetupRepository,
        private readonly AntenneRepository $antenneRepository,
        private readonly NewMeetupNotifier $newMeetupNotifier,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('meetup-slack-notification')
            ->setDescription('Annonce les nouveaux meetups sur le canal Slack Membres de leur antenne.')
        ;
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->lock()) {
            $io->warning('La commande est déjà en cours d\'exécution dans un autre processus.');

            return Command::SUCCESS;
        }

        $antennes = $this->antenneRepository->getAll();

        $sent = 0;
        $failed = 0;

        foreach ($this->meetupRepository->findUpcomingNotNotifiedOnSlack() as $meetup) {
            $antenne = $antennes[$meetup->codeAntenne] ?? null;
            if (!$antenne instanceof Antenne) {
                continue;
            }

            try {
                if (!$this->newMeetupNotifier->notify($meetup, $antenne)) {
                    continue;
                }
            } catch (\Throwable $e) {
                ++$failed;
                $this->logger->error('Impossible d\'annoncer le nouveau meetup {meetup} sur Slack : {message}', [
                    'meetup' => $meetup->id,
                    'antenne' => $meetup->codeAntenne,
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);

                continue;
            }

            $meetup->slackNotifiedAt = $this->now();
            $this->meetupRepository->save($meetup);
            ++$sent;
        }

        $io->writeln(sprintf('%d meetup(s) annoncé(s), %d échec(s).', $sent, $failed));

        return $failed === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
