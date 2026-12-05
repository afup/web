<?php

declare(strict_types=1);

namespace AppBundle\Association\Form;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\SponsoringAnnuel;
use AppBundle\Association\Enum\NiveauSponsoring;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Saisie d'un sponsoring : les champs peuvent être vides le temps de la validation, pas ceux de l'entité.
 */
final class SponsoringAnnuelData
{
    #[Assert\NotNull]
    public ?NiveauSponsoring $niveau = null;

    #[Assert\NotNull]
    public ?\DateTimeImmutable $dateDebut = null;

    #[Assert\NotNull]
    #[Assert\GreaterThanOrEqual(propertyPath: 'dateDebut', message: 'La date de fin doit être postérieure ou égale à la date de début.')]
    public ?\DateTimeImmutable $dateFin = null;

    public static function fromSponsoring(SponsoringAnnuel $sponsoring): self
    {
        $data = new self();
        $data->niveau = $sponsoring->getNiveau();
        $data->dateDebut = $sponsoring->dateDebut;
        $data->dateFin = $sponsoring->dateFin;

        return $data;
    }

    /**
     * À appeler sur une saisie validée.
     */
    public function toSponsoring(CompanyMember $entreprise): SponsoringAnnuel
    {
        return new SponsoringAnnuel($entreprise, $this->validNiveau(), $this->validDate($this->dateDebut), $this->validDate($this->dateFin));
    }

    /**
     * À appeler sur une saisie validée.
     */
    public function applyTo(SponsoringAnnuel $sponsoring): void
    {
        $sponsoring->changerNiveau($this->validNiveau());
        $sponsoring->dateDebut = $this->validDate($this->dateDebut);
        $sponsoring->dateFin = $this->validDate($this->dateFin);
    }

    private function validNiveau(): NiveauSponsoring
    {
        return $this->niveau ?? throw new \LogicException('Saisie de parrainage non validée');
    }

    private function validDate(?\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date ?? throw new \LogicException('Saisie de parrainage non validée');
    }
}
