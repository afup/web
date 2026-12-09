<?php

declare(strict_types=1);

namespace AppBundle\Association\Form;

use Symfony\Component\Validator\Constraints as Assert;

final class TagFormationData
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public ?string $libelle = null;
}
