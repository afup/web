<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\TagFormation;
use AppBundle\Association\Enum\NiveauSponsoring;
use AppBundle\Association\SponsoringAnnuel\NiveauxSponsoringEnCours;

/**
 * L'annuaire des entreprises adhérentes : les sponsors mis en avant d'abord, par niveau, puis les autres.
 * Il peut être filtré sur les entreprises qui proposent des formations, et sur un domaine de formation.
 */
final readonly class AnnuaireEntreprises
{
    /**
     * @param list<AnnuaireSection> $sections sections non vides, du niveau le plus haut aux non-sponsors
     * @param FiltreAnnuaire $filtre filtre appliqué, sans domaine inconnu
     * @param list<TagFormation> $domainesFormation domaines des entreprises de l'annuaire qui proposent des formations, par ordre alphabétique
     * @param bool $formationsDisponibles au moins une entreprise de l'annuaire propose des formations : sinon, le filtre est masqué
     */
    private function __construct(
        public array $sections,
        public FiltreAnnuaire $filtre,
        public array $domainesFormation,
        public bool $formationsDisponibles,
    ) {}

    /**
     * Le filtre retire des entreprises sans toucher aux sections ni à l'ordre des entreprises restantes.
     *
     * Dans chaque section, l'ordre change chaque jour pour que ce ne soit pas toujours la même entreprise en tête.
     * Il dépend seulement du jour et de l'entreprise : tous les visiteurs voient le même ordre dans la journée.
     *
     * @param list<CompanyMember> $entreprises
     */
    public static function organiser(
        array $entreprises,
        NiveauxSponsoringEnCours $niveauxEnCours,
        \DateTimeImmutable $jour,
        FiltreAnnuaire $filtre = new FiltreAnnuaire(),
    ): self {
        $domaines = [];
        $formationsDisponibles = false;
        foreach ($entreprises as $entreprise) {
            if (!$entreprise->proposeDesFormations()) {
                continue;
            }
            $formationsDisponibles = true;
            foreach ($entreprise->getTagsFormation() as $tag) {
                $domaines[$tag->slug] = $tag;
            }
        }
        usort($domaines, static fn(TagFormation $a, TagFormation $b): int => strcasecmp($a->libelle, $b->libelle));
        // Sans entreprise qui propose des formations, le filtre est masqué : un lien filtré affiche tout l'annuaire.
        $filtre = $formationsDisponibles
            ? $filtre->avecDomainesConnus(array_map(static fn(TagFormation $tag): string => $tag->slug, $domaines))
            : new FiltreAnnuaire();

        $parNiveau = [];
        foreach ($entreprises as $entreprise) {
            if (!$filtre->accepte($entreprise)) {
                continue;
            }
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

        return new self($sections, $filtre, $domaines, $formationsDisponibles);
    }

    /**
     * Les sponsors mis en avant, du niveau le plus haut au plus bas, dans l'ordre du jour au sein d'un niveau.
     *
     * @return list<CompanyMember>
     */
    public function getSponsors(): array
    {
        $sponsors = [];
        foreach ($this->sections as $section) {
            if ($section->niveau instanceof NiveauSponsoring) {
                array_push($sponsors, ...$section->entreprises);
            }
        }

        return $sponsors;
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
