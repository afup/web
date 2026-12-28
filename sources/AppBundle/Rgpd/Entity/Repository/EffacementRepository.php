<?php

declare(strict_types=1);

namespace AppBundle\Rgpd\Entity\Repository;

use AppBundle\Association\Entity\Utilisateur;
use AppBundle\Doctrine\EntityRepository;
use AppBundle\Rgpd\Entity\Effacement;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends EntityRepository<Effacement>
 */
final class EffacementRepository extends EntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Effacement::class);
    }

    /**
     * @return list<array{effacement: Effacement, prenom: ?string, nom: ?string}> Prénom et nom de l'administrateur
     */
    public function listerAvecAdministrateur(): array
    {
        /** @var list<array{effacement: Effacement, prenom: ?string, nom: ?string}> $lignes */
        $lignes = $this->createQueryBuilder('e')
            ->select('e AS effacement', 'a.firstname AS prenom', 'a.lastname AS nom')
            ->leftJoin(Utilisateur::class, 'a', 'WITH', 'a.id = e.idAdministrateur')
            ->orderBy('e.dateEffacement', 'DESC')
            ->addOrderBy('e.id', 'DESC')
            ->getQuery()
            ->getResult();

        return $lignes;
    }
}
