<?php

declare(strict_types=1);

namespace AppBundle\Command;

use AppBundle\Association\SponsoringAnnuel\RappelsRenouvellement;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'sponsoring:rappel-renouvellement',
    description: 'Envoie les rappels de renouvellement des sponsorings annuels (J-45 et J-20)',
)]
final class SponsoringRappelRenouvellementCommand extends Command
{
    public function __construct(
        private readonly RappelsRenouvellement $rappelsRenouvellement,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Liste les rappels dus sans les envoyer');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $simulation = (bool) $input->getOption('dry-run');

        $rappels = $this->rappelsRenouvellement->envoyer($this->clock->now(), $simulation);
        if ($rappels === []) {
            $io->writeln('Aucun rappel à envoyer.');

            return Command::SUCCESS;
        }

        $enEchec = 0;
        foreach ($rappels as $rappelDu) {
            $statut = match (true) {
                $simulation => 'à envoyer',
                $rappelDu->envoye => 'envoyé',
                default => 'échec',
            };
            if (!$simulation && !$rappelDu->envoye) {
                $enEchec++;
            }
            $io->writeln(sprintf(
                '%s, fin le %s, rappel J-%d : %s (%s)',
                $rappelDu->sponsoring->entreprise->companyName,
                $rappelDu->sponsoring->dateFin->format('d/m/Y'),
                $rappelDu->rappel->value,
                $statut,
                $rappelDu->destinataires === [] ? 'aucun gestionnaire, envoyé à sponsors@afup.org' : implode(', ', $rappelDu->destinataires),
            ));
        }

        return $enEchec === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
