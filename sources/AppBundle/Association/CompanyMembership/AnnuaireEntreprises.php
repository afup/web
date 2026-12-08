<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\SponsoringAnnuel\NiveauxSponsoringEnCours;

/**
 * L'annuaire des entreprises adhérentes : les sponsors mis en avant d'abord, par niveau, puis les autres.
 */
final readonly class AnnuaireEntreprises
{
    /**
     * @param list<AnnuaireSection> $sections sections non vides, du niveau le plus haut aux non-sponsors
     */
    private function __construct(public array $sections) {}

    /**
     * Dans chaque section, l'ordre change chaque jour pour que ce ne soit pas toujours la même entreprise en tête.
     * Il dépend seulement du jour et de l'entreprise : tous les visiteurs voient le même ordre dans la journée.
     *
     * @param list<CompanyMember> $entreprises
     */
    public static function organiser(array $entreprises, NiveauxSponsoringEnCours $niveauxEnCours, \DateTimeImmutable $jour): self
    {
        $parNiveau = [];
        foreach ($entreprises as $entreprise) {
            $niveau = $niveauxEnCours->getNiveau($entreprise);
            $parNiveau[$niveau?->isMisEnAvantDansAnnuaire() === true ? $niveau->value : ''][] = $entreprise;
        }

        $niveauxMisEnAvant = array_filter(NiveauSponsoring::cases(), static fn(NiveauSponsoring $niveau): bool => $niveau->isMisEnAvantDansAnnuaire());

        $sections = [];
        foreach ([...$niveauxMisEnAvant, null] as $niveau) {
            $entreprisesSection = $parNiveau[$niveau instanceof NiveauSponsoring ? $niveau->value : ''] ?? [];
            if ($entreprisesSection === []) {
                continue;
            }
            $sections[] = new AnnuaireSection($niveau, self::shuffleForDay($entreprisesSection, $jour));
        }

        return new self($sections);
    }

    /**
     * @param non-empty-list<CompanyMember> $entreprises
     *
     * @return list<CompanyMember>
     */
    private static function shuffleForDay(array $entreprises, \DateTimeImmutable $jour): array
    {
        $cleJour = $jour->format('Y-m-d');
        $sortKey = static fn(CompanyMember $entreprise): string => hash('xxh3', $cleJour . '#' . $entreprise->id);

        usort(
            $entreprises,
            static fn(CompanyMember $a, CompanyMember $b): int => [$sortKey($a), $a->id] <=> [$sortKey($b), $b->id],
        );

        return $entreprises;
    }
}
