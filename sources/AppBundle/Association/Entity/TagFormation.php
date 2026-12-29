<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity;

use AppBundle\Association\Entity\Repository\TagFormationRepository;
use Cocur\Slugify\Slugify;
use Doctrine\ORM\Mapping as ORM;

/**
 * Domaine de formation, administré par l'AFUP, que les entreprises choisissent pour décrire leurs formations.
 */
#[ORM\Entity(repositoryClass: TagFormationRepository::class)]
#[ORM\Table(name: 'afup_tag_formation')]
class TagFormation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(options: ['unsigned' => true])]
    public int $id;

    /**
     * Fixé à la création, il identifie le domaine dans l'URL de l'annuaire filtré : renommer le tag ne casse pas les liens partagés.
     */
    #[ORM\Column(length: 100, unique: true)]
    public readonly string $slug;

    public function __construct(
        #[ORM\Column(length: 100, unique: true)]
        public string $libelle,
    ) {
        $this->slug = new Slugify()->slugify($libelle);
    }
}
