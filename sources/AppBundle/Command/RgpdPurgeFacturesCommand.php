<?php

declare(strict_types=1);

namespace AppBundle\Command;

use AppBundle\Rgpd\PurgeFactures;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'rgpd:purge-factures', description: 'Efface l\'identité conservée sur les factures des comptes effacés, une fois la durée légale passée')]
readonly class RgpdPurgeFacturesCommand
{
    public function __construct(private PurgeFactures $purgeFactures) {}

    public function __invoke(OutputInterface $output): int
    {
        $output->writeln(sprintf('%d cotisation(s), facture(s) ou billet(s) purgé(s)', $this->purgeFactures->purger()));

        return Command::SUCCESS;
    }
}
