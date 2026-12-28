<?php

declare(strict_types=1);

namespace AppBundle\CFP;

use Afup\Site\Utils\Utils;
use AppBundle\Event\Model\Event;
use AppBundle\Event\Entity\Speaker;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class PhotoStorage
{
    private Filesystem $filesystem;

    public const string DIR_ORIGINAL = 'originals';
    public const string DIR_THUMBS = 'thumbnails';

    public const array FORMAT = [
        'originals' => ['width' => 1000, 'height' => 1000],
        'thumbnails' => ['width' => 90, 'height' => 120],
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%/htdocs/uploads/speakers')]
        private string $basePath,
        #[Autowire('%kernel.project_dir%/htdocs')]
        private string $legacyBasePath,
    ) {
        $this->filesystem = new Filesystem();
    }

    public function store(File $photo, Speaker $speaker): string
    {
        $fileName = $speaker->id . '.' . $photo->guessExtension();
        $directory = $this->basePath . '/' . $speaker->eventId . '/' . self::DIR_ORIGINAL;
        $this->createDirectory($directory);
        $this->removeAllFormats($speaker->id, $speaker->eventId);

        $photo->move($directory, $fileName);

        return $fileName;
    }

    /**
     * Copie la photo originale d'une ligne (autre édition) vers une ligne déjà enregistrée (id requis).
     * Retourne le nom de fichier de la cible, ou null si la source n'a pas de photo.
     */
    public function copyFrom(Speaker $source, Speaker $target): ?string
    {
        if ($source->photo === null) {
            return null;
        }
        $sourcePath = $this->getPath($source, self::DIR_ORIGINAL);
        if (!is_file($sourcePath)) {
            return null;
        }

        $fileName = $target->id . '.' . pathinfo($sourcePath, PATHINFO_EXTENSION);
        $directory = $this->basePath . '/' . $target->eventId . '/' . self::DIR_ORIGINAL;
        $this->createDirectory($directory);
        $this->removeAllFormats($target->id, $target->eventId);
        $this->filesystem->copy($sourcePath, $directory . '/' . $fileName, true);

        return $fileName;
    }

    /**
     * Supprime toutes les photos d'une ligne, y compris l'ancienne au format des sites d'évènements.
     */
    public function delete(int $speakerId, int $eventId): void
    {
        $this->removeAllFormats($speakerId, $eventId);
        // L'id est propre à la ligne : inutile de connaître le dossier de l'évènement
        $this->filesystem->remove(glob($this->legacyBasePath . '/templates/*/images/intervenants/' . $speakerId . '.jpg') ?: []);
    }

    private function removeAllFormats(int $speakerId, int $eventId): void
    {
        foreach (array_keys(self::FORMAT) as $format) {
            $this->filesystem->remove(glob($this->basePath . '/' . $eventId . '/' . $format . '/' . $speakerId . '.*') ?: []);
        }
    }

    public function getUrl(Speaker $speaker, $format = null): ?string
    {
        if ($format === null) {
            $format = self::DIR_THUMBS;
        }
        if (!in_array($format, [self::DIR_ORIGINAL, self::DIR_THUMBS])) {
            throw new \UnexpectedValueException(sprintf('Bad format: %s', $format));
        }
        // Sans nom de fichier, le chemin serait celui du dossier, qui existe
        if ($speaker->photo === null || $speaker->photo === '') {
            return null;
        }
        // We have to check if the file exists or create it from the original size
        if ($format !== self::DIR_ORIGINAL && !$this->filesystem->exists($this->getPath($speaker, $format))) {
            $this->generateFormat($speaker, $format);
        }

        if ($this->filesystem->exists($this->getPath($speaker, $format))) {
            return '/uploads/speakers/' . $speaker->eventId . '/' . $format . '/' . $speaker->photo;
        }

        return null;
    }

    public function getPath(Speaker $speaker, string $format): string
    {
        if (!in_array($format, [self::DIR_ORIGINAL, self::DIR_THUMBS])) {
            throw new \UnexpectedValueException(sprintf('Bad format: %s', $format));
        }

        $directory = $this->basePath . '/' . $speaker->eventId . '/' . $format;
        $this->createDirectory($directory);

        return $directory . '/' . $speaker->photo;
    }

    public function storeLegacy(UploadedFile $photo, Event $event, Speaker $speaker): string
    {
        $dir = '/templates/' . $event->getPath() . '/images/intervenants';
        $path = $dir . '/' . $speaker->id . '.jpg';
        // Transformation en 90x120 JPG pour simplifier
        if ($photo->getMimeType() === 'image/png') {
            $img = imagecreatefrompng($photo->getRealPath());
        } else {
            $img = imagecreatefromjpeg($photo->getRealPath());
        }
        $width = imagesx($img);
        $height = imagesy($img);
        if ($width !== 90 || $height !== 120) {
            $oldImg = $img;
            $img = imagecreatetruecolor(90, 120);
            imagecopyresampled($img, $oldImg, 0, 0, 0, 0, 90, 120, $width, $height);
        }
        $this->createDirectory($this->legacyBasePath . $dir);
        imagejpeg($img, $this->legacyBasePath . $path, 90);

        return $path;
    }

    public function getLegacyUrl(Event $event, Speaker $speaker): ?string
    {
        $path = '/templates/' . $event->getPath() . '/images/intervenants/' . $speaker->id . '.jpg';
        if (is_file($this->legacyBasePath . $path)) {
            return $path;
        }

        return null;
    }

    public function storeFromGravatar(Speaker $speaker): ?string
    {
        $tmpImagePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('gravatar-', true) . '.jpg';
        // Transformation en 90x120 JPG pour simplifier
        $url = Utils::get_gravatar((string) $speaker->email, 90);
        $img = @imagecreatefromjpeg($url);
        if ($img === false) {
            $img = imagecreatefrompng($url);
        }
        if (imagejpeg($img, $tmpImagePath, 90)) {
            return $this->store(new File($tmpImagePath), $speaker);
        }

        return null;
    }

    private function generateFormat(Speaker $speaker, string $format): void
    {
        $originalPath = $this->getPath($speaker, self::DIR_ORIGINAL);
        $formatPath = $this->getPath($speaker, $format);

        $size = self::FORMAT[$format];

        if (file_exists($originalPath) === false) {
            return ;
        }
        $ext = substr((string) $speaker->photo, -4);
        $transparent = false;
        // This part is just our old script. We should do better
        if ($ext === '.png') {
            $transparent = true;
            $img = imagecreatefrompng($originalPath);
        } else {
            $img = imagecreatefromjpeg($originalPath);
        }
        $originalWidth = $width = imagesx($img);
        $originalHeight = $height = imagesy($img);
        if ($width > $size['width'] || $height > $size['height']) {
            $oldImg = $img;

            $ratio = $width / $height;

            /**
             *  RATIO = WIDTH / HEIGHT
             *
             *  RATIO / WIDTH = 1 / HEIGHT ==> WIDTH / RATIO = HEIGHT
             *  RATIO x HEIGHT = WIDTH
             *
             * **************************
             * HEIGHT = WIDTH / RATIO
             * WIDTH = RATIO x HEIGHT
             * **************************
             */


            if ($width > $size['width']) {
                $width = $size['width'];
                $height = (int) ($width / $ratio);
            }
            // If after that, height is still to high
            if ($height > $size['height']) {
                $height = $size['height'];
                $width = (int) ($ratio * $height);
            }

            $img = imagecreatetruecolor($width, $height);
            if ($transparent) {
                imagecolortransparent($img, imagecolorallocatealpha($img, 0, 0, 0, 127));
                imagealphablending($img, false);
                imagesavealpha($img, true);
            }
            imagecopyresampled($img, $oldImg, 0, 0, 0, 0, $width, $height, $originalWidth, $originalHeight);
        }
        if ($ext === '.png') {
            imagepng($img, $formatPath, 9);
        } else {
            imagejpeg($img, $formatPath, 98);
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
}
