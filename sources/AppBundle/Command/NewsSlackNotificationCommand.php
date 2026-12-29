<?php

declare(strict_types=1);

namespace AppBundle\Command;

use AppBundle\Site\Entity\Repository\ArticleRepository;
use AppBundle\Site\NewArticleNotifier;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Annonce sur le canal général du Slack Membres les actualités du blog publiées
 * qui ne l'ont pas encore été (y compris les publications programmées, une fois en ligne).
 * Une actualité dont l'annonce a échoué est retentée à chaque exécution.
 */
class NewsSlackNotificationCommand extends Command
{
    use ClockAwareTrait;
    use LockableTrait;

    // Les actualités publiées avant cette période ne sont jamais annoncées, pour ne pas inonder le canal
    private const string MAX_AGE = '-7 days';

    public function __construct(
        private readonly ArticleRepository $articleRepository,
        private readonly NewArticleNotifier $newArticleNotifier,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('news-slack-notification')
            ->setDescription('Annonce les nouvelles actualités du blog sur le canal général du Slack Membres.')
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

        $sent = 0;
        $failed = 0;

        foreach ($this->articleRepository->findPublishedActualitesNotNotifiedOnSlack($this->now()->modify(self::MAX_AGE)) as $article) {
            try {
                if (!$this->newArticleNotifier->notify($article)) {
                    $io->info('Aucun canal Slack général configuré (SLACK_MEMBRE_CANAL_GENERAL), aucune annonce envoyée.');

                    return Command::SUCCESS;
                }
            } catch (\Throwable $e) {
                ++$failed;
                $this->logger->error('Impossible d\'annoncer l\'actualité {article} sur Slack : {message}', [
                    'article' => $article->id,
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);

                continue;
            }

            $article->slackNotifiedAt = $this->now();
            $this->articleRepository->save($article);
            ++$sent;
        }

        $io->writeln(sprintf('%d actualité(s) annoncée(s), %d échec(s).', $sent, $failed));

        return $failed === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
