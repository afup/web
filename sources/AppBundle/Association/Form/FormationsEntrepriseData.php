<?php

declare(strict_types=1);

namespace AppBundle\Association\Form;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\TagFormation;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Formations proposées par une entreprise : l'URL de sa page formations et ses domaines vont ensemble.
 * Les deux vides : l'entreprise ne propose pas de formations.
 */
final class FormationsEntrepriseData
{
    #[Assert\Url(message: 'Cette URL n\'est pas valide, elle doit commencer par https://.', protocols: ['https'], requireTld: true)]
    #[Assert\Length(max: 255)]
    #[Assert\When('this.tags !== []', constraints: [new Assert\NotBlank(message: 'Indiquez l\'URL de votre page formations.')])]
    public ?string $url = null;

    /** @var list<TagFormation> */
    #[Assert\Count(max: CompanyMember::MAX_TAGS_FORMATION, maxMessage: 'Choisissez au plus {{ limit }} domaines de formation.')]
    #[Assert\When('this.url not in [null, \'\']', constraints: [new Assert\Count(min: 1, minMessage: 'Choisissez au moins un domaine de formation.')])]
    public array $tags = [];

    public static function fromEntreprise(CompanyMember $entreprise): self
    {
        $data = new self();
        $data->url = $entreprise->formationsUrl;
        $data->tags = $entreprise->getTagsFormation();

        return $data;
    }

    public function applyTo(CompanyMember $entreprise): void
    {
        $url = trim((string) $this->url);
        $entreprise->formationsUrl = $url !== '' ? $url : null;
        $entreprise->setTagsFormation($this->tags);
    }
}
