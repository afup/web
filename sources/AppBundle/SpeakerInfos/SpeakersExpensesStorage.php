<?php

declare(strict_types=1);

namespace AppBundle\SpeakerInfos;

use AppBundle\Event\Model\Repository\EventRepository;
use AppBundle\Event\Entity\Speaker;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

use function Symfony\Component\String\u;

final readonly class SpeakersExpensesStorage
{
    /**
     * Extensions acceptées, déterminées à partir du contenu du fichier, et leur type de contenu.
     */
    public const array CONTENT_TYPES = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    private Filesystem $filesystem;

    public function __construct(
        #[Autowire('%app.speaker_expenses_dir%')]
        private string $basePath,
        private EventRepository $eventRepository,
        private LoggerInterface $logger,
    ) {
        $this->filesystem = new Filesystem();
    }

    /**
     * Un suffixe aléatoire est ajouté au nom nettoyé, comme dans FeuilleImageStorage : deux dépôts du même
     * orateur avec des noms de client différents (ou identiques) ne s'écrasent plus mutuellement.
     *
     * @return string le nom du fichier tel qu'il est présenté à l'orateur (sans le préfixe de l'orateur)
     */
    public function store(UploadedFile $file, Speaker $speaker): string
    {
        $extension = (string) $file->guessExtension();
        if (!isset(self::CONTENT_TYPES[$extension])) {
            throw new FileException('Only PDF, JPEG and PNG files are accepted.');
        }

        $basename = sprintf('%s-%s.%s', $this->sanitizeBasename($file->getClientOriginalName()), bin2hex(random_bytes(6)), $extension);
        $directory = $this->getDir($speaker);

        $this->createDirectory($directory);
        $file->move($directory, $this->buildFilename($basename, $speaker));

        return $basename;
    }

    public function delete(string $filename, Speaker $speaker): void
    {
        if ($filename === '' || basename($filename) !== $filename || str_contains($filename, '\\') || str_starts_with($filename, '.')) {
            return;
        }

        $file = $this->buildFilename($filename, $speaker);
        $dirname = $this->getDir($speaker);
        $path = $dirname . '/' . $file;
        if ($this->filesystem->exists($path)) {
            $this->filesystem->remove($path);
        }
    }

    /**
     * @return list<array{basename: string, path: non-falsy-string}>
     */
    public function getFiles(Speaker $speaker): array
    {
        $directory = $this->getDir($speaker);
        $this->createDirectory($directory);

        $finder = new Finder();
        $iterator = $finder->files()->name(sprintf('%d_*', $speaker->id))->in($directory);

        $files = [];
        foreach ($iterator as $file) {
            $basename = substr($file->getBasename(), strlen(sprintf('%d_', $speaker->id)));
            $files[] = [
                'basename' => $basename,
                'path' => $directory . '/' . $file->getBasename(),
            ];
        }
        return $files;
    }

    public function cleanFiles($duration = 'P12M'): void
    {
        $beforeDate = new \DateTime();
        $beforeDate->sub(new \DateInterval($duration));

        $this->logger->info(sprintf('Speakers Expenses Storage clean before "%s"', $beforeDate->format('Y-m-d')));

        $events = $this->eventRepository->getPreviousEventsBefore($beforeDate);
        foreach ($events as $event) {
            $this->logger->info(sprintf('Event "%s" #%d [%s]: ', $event->getTitle(), $event->getId(), $event->getDateStart()->format('Y-m-d')));

            $directory = $this->basePath . '/' . $event->getId();

            if ($this->filesystem->exists($directory)) {
                $this->filesystem->remove($directory);
                $this->logger->info(sprintf('Removing "%s" directory OK', $directory));
            }
        }
    }

    private function createDirectory(string $directory): void
    {
        try {
            $this->filesystem->mkdir($directory, 0755);
        } catch (IOException $exception) {
            throw new FileException('Could not create directory for storage', 0, $exception);
        }
    }

    private function getDir(Speaker $speaker): string
    {
        return $this->basePath . '/' . $speaker->eventId;
    }

    private function buildFilename(string $file, Speaker $speaker): string
    {
        return sprintf('%d_%s', $speaker->id, $file);
    }

    private function sanitizeBasename(string $originalName): string
    {
        $name = u(pathinfo($originalName, PATHINFO_FILENAME))
            ->ascii()
            ->replaceMatches('/[^A-Za-z0-9_-]+/', '-')
            ->trim('-')
            ->lower()
            ->truncate(100)
            ->toString();

        return $name !== '' ? $name : 'document';
    }
}
