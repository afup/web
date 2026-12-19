<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity;

use AppBundle\Association\Entity\Repository\RattachementEntrepriseRepository;
use AppBundle\Association\Enum\OrigineRattachement;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RattachementEntrepriseRepository::class)]
#[ORM\Table(name: 'afup_personnes_physiques_rattachements')]
class RattachementEntreprise
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Column(name: 'id_personne_physique')]
    public int $userId;

    #[ORM\Column(name: 'id_personne_morale')]
    public int $companyId;

    #[ORM\Column(name: 'date_debut', type: 'datetime_immutable')]
    public \DateTimeImmutable $dateDebut;

    /**
     * Null tant que la personne est rattachée.
     */
    #[ORM\Column(name: 'date_fin', type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $dateFin = null;

    #[ORM\Column(length: 20, enumType: OrigineRattachement::class)]
    public OrigineRattachement $origine = OrigineRattachement::Suivi;
}
