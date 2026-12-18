<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Association\Entity\CompanyMember;
use Symfony\Component\HttpFoundation\InputBag;

/**
 * Filtre de l'annuaire des entreprises, lu dans l'URL pour pouvoir partager une liste déjà filtrée :
 * `?formations=1` pour les entreprises qui proposent des formations, `&domaine=<slug>` pour un seul domaine.
 */
final readonly class FiltreAnnuaire
{
    public function __construct(
        public bool $formations = false,
        public ?string $domaine = null,
    ) {}

    /**
     * Le domaine n'a de sens qu'avec le filtre formations ; un domaine inconnu est ignoré (voir avecDomainesConnus()).
     *
     * @param InputBag<string> $query
     */
    public static function fromQuery(InputBag $query): self
    {
        $formations = $query->getBoolean('formations');
        $domaine = trim($query->getString('domaine'));

        return new self($formations, $formations && $domaine !== '' ? $domaine : null);
    }

    /**
     * @param list<string> $slugsConnus
     */
    public function avecDomainesConnus(array $slugsConnus): self
    {
        if ($this->domaine === null || in_array($this->domaine, $slugsConnus, true)) {
            return $this;
        }

        return new self($this->formations);
    }

    public function accepte(CompanyMember $entreprise): bool
    {
        if (!$this->formations) {
            return true;
        }

        if (!$entreprise->proposeDesFormations()) {
            return false;
        }

        return $this->domaine === null || $entreprise->hasTagFormation($this->domaine);
    }
}
