<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity;

use AppBundle\Association\Entity\Repository\ClicFormationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Clic d'un visiteur sur le lien vers la page formations d'une entreprise. La date permet de sortir les chiffres par période.
 */
#[ORM\Entity(repositoryClass: ClicFormationRepository::class)]
#[ORM\Table(name: 'afup_formation_clic')]
class ClicFormation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(options: ['unsigned' => true])]
    public int $id;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: CompanyMember::class)]
        #[ORM\JoinColumn(name: 'id_personne_morale', nullable: false, onDelete: 'CASCADE')]
        public readonly CompanyMember $entreprise,
        #[ORM\Column(type: 'datetime_immutable')]
        public readonly \DateTimeImmutable $date,
    ) {}
}
