<?php

declare(strict_types=1);

namespace AppBundle\Site;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\AsciiSlugger;

final readonly class FeuilleImageStorage
{
    private const array ALLOWED_EXTENSIONS = ['jpg', 'gif', 'png'];

    public function __construct(
        #[Autowire('%kernel.project_dir%/htdocs/templates/site/images')]
        private string $storageDir,
    ) {}

    /**
     * Le nom et l'extension du fichier sont générés côté serveur : le nom envoyé par le client n'est repris
     * que sous forme de slug, suivi d'un suffixe aléatoire, pour ne jamais écraser un fichier existant.
     *
     * @return string le nom du fichier enregistré
     */
    public function store(UploadedFile $file): string
    {
        $extension = $file->guessExtension();

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new FileException('Unsupported image format.');
        }

        $slug = new AsciiSlugger()->slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))->lower()->truncate(60)->toString();
        $fileName = sprintf('%s-%s.%s', $slug !== '' ? $slug : 'feuille', bin2hex(random_bytes(6)), $extension);
        $file->move($this->storageDir, $fileName);

        return $fileName;
    }
}
