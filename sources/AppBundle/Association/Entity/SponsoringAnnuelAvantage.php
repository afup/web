<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity;

use AppBundle\Association\Enum\AvantageSponsoring;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un avantage d'un sponsoring annuel, figé à partir de la grille en vigueur à la création (ou au changement de niveau) :
 * l'historique garde ce qui a été vendu même si la grille évolue d'une année à l'autre.
 */
#[ORM\Entity]
#[ORM\Table(name: 'afup_sponsoring_annuel_avantage')]
#[ORM\UniqueConstraint(name: 'sponsoring_code', columns: ['id_sponsoring_annuel', 'code'])]
class SponsoringAnnuelAvantage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Column(name: 'quantite_utilisee', options: ['unsigned' => true])]
    private int $quantiteUtilisee = 0;

    private function __construct(
        #[ORM\ManyToOne(targetEntity: SponsoringAnnuel::class, inversedBy: 'avantages')]
        #[ORM\JoinColumn(name: 'id_sponsoring_annuel', nullable: false, onDelete: 'CASCADE')]
        public readonly SponsoringAnnuel $sponsoring,
        /** Valeur de AvantageSponsoring au moment de la création. */
        #[ORM\Column(length: 50)]
        public readonly string $code,
        #[ORM\Column(length: 255)]
        public readonly string $libelle,
        #[ORM\Column(length: 50)]
        public readonly string $rubrique,
        /** Avantage avec une quantité ; sinon il est seulement réalisé ou non. */
        #[ORM\Column]
        public readonly bool $quantifiable,
        /** En place dès le début du sponsoring (logo, annuaire…) : rien à suivre. */
        #[ORM\Column(name: 'inclus_d_office')]
        public readonly bool $inclusDOffice,
        #[ORM\Column(name: 'quantite_prevue', options: ['unsigned' => true])]
        private int $quantitePrevue,
        /** Ordre de la grille, qui liste les avantages rubrique par rubrique. */
        #[ORM\Column(options: ['unsigned' => true])]
        private int $position,
    ) {}

    public static function fromGrille(SponsoringAnnuel $sponsoring, AvantageSponsoring $avantage, int $quantitePrevue, int $position): self
    {
        return new self(
            $sponsoring,
            $avantage->value,
            $avantage->label(),
            $avantage->getRubrique(),
            $avantage->isQuantifiable(),
            $avantage->isInclusDOffice(),
            $quantitePrevue,
            $position,
        );
    }

    /**
     * Changement de niveau : l'avantage reste prévu, avec la quantité et la place de la nouvelle grille.
     */
    public function reprendreDansGrille(int $quantitePrevue, int $position): void
    {
        $this->quantitePrevue = $quantitePrevue;
        $this->position = $position;
    }

    public function getQuantitePrevue(): int
    {
        return $this->quantitePrevue;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getQuantiteUtilisee(): int
    {
        return $this->quantiteUtilisee;
    }

    public function enregistrerUtilisation(int $quantiteUtilisee): void
    {
        $this->quantiteUtilisee = $quantiteUtilisee;
    }

    public function isSuiviParProfilPublic(): bool
    {
        return AvantageSponsoring::tryFrom($this->code)?->isSuiviParProfilPublic() ?? false;
    }

    public function isRealise(): bool
    {
        if ($this->inclusDOffice) {
            return true;
        }

        if ($this->isSuiviParProfilPublic()) {
            return $this->sponsoring->entreprise->getMissingPublicProfileInformation() === [];
        }

        return $this->quantiteUtilisee >= $this->quantitePrevue;
    }

    public function getPourcentage(): int
    {
        return $this->quantitePrevue === 0 ? 0 : (int) round(min($this->quantiteUtilisee, $this->quantitePrevue) * 100 / $this->quantitePrevue);
    }
}
