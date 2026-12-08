<?php

declare(strict_types=1);

namespace AppBundle\Association\Enum;

/**
 * Avantages d'un sponsoring annuel, dans l'ordre d'affichage. La grille par niveau est dans getQuantitePrevue().
 */
enum AvantageSponsoring: string
{
    case AdhesionEntreprise = 'adhesion_entreprise';
    case PresenceAnnuaire = 'presence_annuaire';
    case AnnonceSignature = 'annonce_signature';
    case ArticleMeetOurSponsor = 'article_meet_our_sponsor';
    case LogoPageAccueil = 'logo_page_accueil';
    case LogoMailings = 'logo_mailings';
    case LogoBanniereYoutube = 'logo_banniere_youtube';
    case LogoSlidesMeetup = 'logo_slides_meetup';
    case PageSponsors = 'page_sponsors';
    case NotreSponsorPresente = 'notre_sponsor_presente';
    case ArticleLinkedin = 'article_linkedin';
    case NewsletterEn3Mots = 'newsletter_en_3_mots';
    case ArticleFocusNewsletter = 'article_focus_newsletter';
    case BetaTest = 'beta_test';
    case BarometreRecapitulatif = 'barometre_recapitulatif';
    case BarometreDossier = 'barometre_dossier';
    case BarometreAccesPersonnalise = 'barometre_acces_personnalise';
    case SessionLive = 'session_live';
    case SessionLiveEnregistree = 'session_live_enregistree';
    case SessionLiveReplayNewsletter = 'session_live_replay_newsletter';
    case PresenceEvenements = 'presence_evenements';

    public function label(): string
    {
        return match ($this) {
            self::AdhesionEntreprise => "Personnes rattachées à l'adhésion entreprise",
            self::PresenceAnnuaire => "Présence dans l'annuaire des entreprises",
            self::AnnonceSignature => 'Annonce du sponsoring sur LinkedIn, Bluesky et Mastodon',
            self::ArticleMeetOurSponsor => 'Article « Meet our sponsor »',
            self::LogoPageAccueil => "Logo en bas de la page d'accueil d'afup.org",
            self::LogoMailings => 'Logo en bas des mailings (newsletter, veille, sympathisants)',
            self::LogoBanniereYoutube => 'Logo dans la bannière YouTube',
            self::LogoSlidesMeetup => "Logo dans les slides d'introduction des meetups des antennes",
            self::PageSponsors => 'Page dédiée aux sponsors sur afup.org',
            self::NotreSponsorPresente => '« Notre sponsor présente » dans la veille',
            self::ArticleLinkedin => 'Article relayant une activité du sponsor sur LinkedIn',
            self::NewsletterEn3Mots => 'Participation à « En 3 mots » dans la newsletter',
            self::ArticleFocusNewsletter => 'Article focus dans la newsletter',
            self::BetaTest => 'Proposition de bêta-test aux membres',
            self::BarometreRecapitulatif => 'Baromètre : récapitulatif global',
            self::BarometreDossier => "Baromètre : dossier d'analyse (PDF)",
            self::BarometreAccesPersonnalise => 'Baromètre : accès personnalisé aux données',
            self::SessionLive => 'Session live de 45 minutes pour les membres',
            self::SessionLiveEnregistree => 'Session enregistrée et partagée sur YouTube',
            self::SessionLiveReplayNewsletter => 'Replay de la session mis en avant dans la newsletter',
            self::PresenceEvenements => 'Une place et le logo sur les évènements (sous réserve)',
        };
    }

    public function getRubrique(): string
    {
        return match ($this) {
            self::AdhesionEntreprise, self::PresenceAnnuaire => 'Adhésion',
            self::AnnonceSignature, self::ArticleMeetOurSponsor, self::LogoPageAccueil, self::LogoMailings,
            self::LogoBanniereYoutube, self::LogoSlidesMeetup, self::PageSponsors => 'Visibilité du logo',
            self::NotreSponsorPresente, self::ArticleLinkedin, self::NewsletterEn3Mots, self::ArticleFocusNewsletter,
            self::BetaTest => 'Activités du sponsor',
            self::BarometreRecapitulatif, self::BarometreDossier, self::BarometreAccesPersonnalise, self::SessionLive,
            self::SessionLiveEnregistree, self::SessionLiveReplayNewsletter => 'Programmes AFUP',
            self::PresenceEvenements => 'Évènements',
        };
    }

    /**
     * Un avantage quantifiable a une quantité par niveau ; les autres sont inclus ou non, et seulement réalisés ou pas.
     */
    public function isQuantifiable(): bool
    {
        return match ($this) {
            self::AdhesionEntreprise, self::NotreSponsorPresente, self::ArticleLinkedin, self::ArticleFocusNewsletter,
            self::SessionLive => true,
            default => false,
        };
    }

    /**
     * Un avantage inclus d'office est en place dès le début du sponsoring, sans action à suivre
     * (le logo reste affiché toute l'année, par exemple). Il n'est inclus que si le niveau le prévoit.
     */
    public function isInclusDOffice(): bool
    {
        return match ($this) {
            self::LogoMailings, self::LogoSlidesMeetup, self::BarometreRecapitulatif => true,
            default => false,
        };
    }

    /**
     * Réalisé quand l'entreprise a complété son profil public, sans saisie en admin.
     */
    public function isSuiviParProfilPublic(): bool
    {
        return $this === self::PresenceAnnuaire;
    }

    /**
     * Quantité prévue par le niveau : 0 si l'avantage n'est pas inclus, 1 s'il l'est sans être quantifiable.
     * Grille des propositions de sponsoring 2027, colonnes Chocolat, Bronze, Argent, Or.
     */
    public function getQuantitePrevue(NiveauSponsoring $niveau): int
    {
        [$chocolat, $bronze, $argent, $or] = match ($this) {
            self::AdhesionEntreprise => [3, 3, 6, 9],
            self::PresenceAnnuaire => [1, 1, 1, 1],
            self::AnnonceSignature => [1, 1, 1, 1],
            self::ArticleMeetOurSponsor => [0, 0, 1, 1],
            self::LogoPageAccueil => [0, 1, 1, 1],
            self::LogoMailings => [0, 1, 1, 1],
            self::LogoBanniereYoutube => [0, 1, 1, 1],
            self::LogoSlidesMeetup => [1, 1, 1, 1],
            self::PageSponsors => [1, 1, 1, 1],
            self::NotreSponsorPresente => [0, 1, 2, 4],
            self::ArticleLinkedin => [0, 1, 1, 2],
            self::NewsletterEn3Mots => [0, 0, 1, 1],
            self::ArticleFocusNewsletter => [0, 0, 0, 2],
            self::BetaTest => [0, 0, 0, 1],
            self::BarometreRecapitulatif => [1, 1, 1, 1],
            self::BarometreDossier => [0, 0, 1, 1],
            self::BarometreAccesPersonnalise => [0, 0, 0, 1],
            self::SessionLive => [0, 0, 1, 2],
            self::SessionLiveEnregistree => [0, 0, 1, 1],
            self::SessionLiveReplayNewsletter => [0, 0, 0, 1],
            self::PresenceEvenements => [1, 1, 1, 1],
        };

        return match ($niveau) {
            NiveauSponsoring::Chocolat => $chocolat,
            NiveauSponsoring::Bronze => $bronze,
            NiveauSponsoring::Argent => $argent,
            NiveauSponsoring::Or => $or,
        };
    }
}
