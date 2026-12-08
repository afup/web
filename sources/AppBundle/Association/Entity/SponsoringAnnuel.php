<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity;

use AppBundle\Association\Entity\Repository\SponsoringAnnuelRepository;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\Enum\RappelRenouvellement;
use AppBundle\Association\SponsoringAnnuel\SponsoringAnnuelAvantageGroup;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Sponsoring annuel de l'AFUP par une entreprise adhérente, de date à date (bornes incluses).
 * Ses avantages sont figés à partir de la grille du niveau : voir SponsoringAnnuelAvantage.
 */
#[ORM\Entity(repositoryClass: SponsoringAnnuelRepository::class)]
#[ORM\Table(name: 'afup_sponsoring_annuel')]
class SponsoringAnnuel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    /** @var Collection<int, SponsoringAnnuelAvantage> */
    #[ORM\OneToMany(targetEntity: SponsoringAnnuelAvantage::class, mappedBy: 'sponsoring', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $avantages;

    #[ORM\Column(name: 'rappel_j45_envoye_le', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $rappelJ45EnvoyeLe = null;

    #[ORM\Column(name: 'rappel_j20_envoye_le', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $rappelJ20EnvoyeLe = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: CompanyMember::class)]
        #[ORM\JoinColumn(name: 'id_personne_morale', nullable: false, onDelete: 'CASCADE')]
        public CompanyMember $entreprise,
        #[ORM\Column(length: 10, enumType: NiveauSponsoring::class)]
        private NiveauSponsoring $niveau,
        #[ORM\Column(name: 'date_debut', type: 'date_immutable')]
        public \DateTimeImmutable $dateDebut,
        #[ORM\Column(name: 'date_fin', type: 'date_immutable')]
        public \DateTimeImmutable $dateFin,
    ) {
        $this->avantages = new ArrayCollection();
        $this->appliquerGrille();
    }

    public function getNiveau(): NiveauSponsoring
    {
        return $this->niveau;
    }

    /**
     * Les avantages suivent la grille en vigueur du nouveau niveau. Un avantage qui reste prévu garde son utilisation ;
     * celui qui n'est plus prévu est retiré avec son utilisation.
     */
    public function changerNiveau(NiveauSponsoring $niveau): void
    {
        if ($niveau === $this->niveau) {
            return;
        }

        $this->niveau = $niveau;
        $this->appliquerGrille();
    }

    public function isRappelEnvoye(RappelRenouvellement $rappel): bool
    {
        return match ($rappel) {
            RappelRenouvellement::J45 => $this->rappelJ45EnvoyeLe instanceof \DateTimeImmutable,
            RappelRenouvellement::J20 => $this->rappelJ20EnvoyeLe instanceof \DateTimeImmutable,
        };
    }

    public function marquerRappelEnvoye(RappelRenouvellement $rappel, \DateTimeImmutable $envoyeLe): void
    {
        match ($rappel) {
            RappelRenouvellement::J45 => $this->rappelJ45EnvoyeLe = $envoyeLe,
            RappelRenouvellement::J20 => $this->rappelJ20EnvoyeLe = $envoyeLe,
        };
    }

    /**
     * Avantages prévus, dans l'ordre de la grille.
     *
     * @return list<SponsoringAnnuelAvantage>
     */
    public function getAvantages(): array
    {
        $avantages = $this->avantages->toArray();
        usort($avantages, static fn(SponsoringAnnuelAvantage $a, SponsoringAnnuelAvantage $b): int => $a->getPosition() <=> $b->getPosition());

        return $avantages;
    }

    /**
     * Avantages à suivre, sans ceux inclus d'office.
     *
     * @return list<SponsoringAnnuelAvantage>
     */
    public function getAvantagesASuivre(): array
    {
        return array_values(array_filter($this->getAvantages(), static fn(SponsoringAnnuelAvantage $avantage): bool => !$avantage->inclusDOffice));
    }

    /**
     * Avantages à suivre dont l'utilisation se saisit en admin : ceux suivis par le profil public se mettent à jour seuls.
     *
     * @return list<SponsoringAnnuelAvantage>
     */
    public function getAvantagesASaisir(): array
    {
        return array_values(array_filter($this->getAvantagesASuivre(), static fn(SponsoringAnnuelAvantage $avantage): bool => !$avantage->isSuiviParProfilPublic()));
    }

    /**
     * @return list<SponsoringAnnuelAvantage>
     */
    public function getAvantagesInclus(): array
    {
        return array_values(array_filter($this->getAvantages(), static fn(SponsoringAnnuelAvantage $avantage): bool => $avantage->inclusDOffice));
    }

    /**
     * @return list<SponsoringAnnuelAvantageGroup>
     */
    public function getAvantagesParRubrique(): array
    {
        return SponsoringAnnuelAvantageGroup::fromAvantages($this->getAvantages());
    }

    /**
     * @return list<SponsoringAnnuelAvantageGroup>
     */
    public function getAvantagesASuivreParRubrique(): array
    {
        return SponsoringAnnuelAvantageGroup::fromAvantages($this->getAvantagesASuivre());
    }

    private function appliquerGrille(): void
    {
        $existants = [];
        foreach ($this->avantages as $avantage) {
            $existants[$avantage->code] = $avantage;
        }

        $prevus = [];
        foreach ($this->niveau->getAvantagesPrevus() as $position => $avantagePrevu) {
            $code = $avantagePrevu->avantage->value;
            $prevus[$code] = true;
            if (isset($existants[$code])) {
                $existants[$code]->reprendreDansGrille($avantagePrevu->quantite, $position);
                continue;
            }
            $this->avantages->add(SponsoringAnnuelAvantage::fromGrille($this, $avantagePrevu->avantage, $avantagePrevu->quantite, $position));
        }

        foreach ($existants as $code => $avantage) {
            if (!isset($prevus[$code])) {
                $this->avantages->removeElement($avantage);
            }
        }
    }
}
