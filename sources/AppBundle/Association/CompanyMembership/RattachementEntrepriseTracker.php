<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Association\Entity\RattachementEntreprise;
use AppBundle\Association\Entity\Repository\RattachementEntrepriseRepository;
use AppBundle\Association\Model\User;
use Psr\Clock\ClockInterface;

final readonly class RattachementEntrepriseTracker
{
    public function __construct(
        private RattachementEntrepriseRepository $repository,
        private ClockInterface $clock,
    ) {}

    public function synchronize(User $user): void
    {
        $userId = $user->getId();
        $companyId = $user->getCompanyId();
        $current = $this->repository->findCurrent($userId);

        // Si aucun changement d'entreprise, on arrête
        if ($current?->companyId === $companyId) {
            return;
        }

        $now = $this->clock->now();

        // S'il y avait déjà rattachement existant, on le marque comme terminé
        if ($current instanceof RattachementEntreprise) {
            $current->dateFin = $now;
            $this->repository->save($current);
        }

        // Si l'utilisateur a une nouvelle entreprise, on crée un nouveau rattachement
        if ($companyId > 0) {
            $rattachement = new RattachementEntreprise();
            $rattachement->userId = $userId;
            $rattachement->companyId = $companyId;
            $rattachement->dateDebut = $now;
            $this->repository->save($rattachement);
        }
    }

    public function forget(int $userId): void
    {
        $this->repository->deleteByUserId($userId);
    }

    public function forgetCompany(int $companyId): void
    {
        $this->repository->deleteByCompanyId($companyId);
    }
}
