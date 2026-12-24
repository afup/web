<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\CompanyPublicProfile;

use AppBundle\Association\Entity\Repository\CompanyMemberRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class LogoAction extends CompanyPublicProfileController
{
    private const array CONTENT_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    public function __construct(
        CompanyMemberRepository $companyMemberRepository,
        #[Autowire('%app.members_logo_dir%')]
        private readonly string $storageDir,
    ) {
        parent::__construct($companyMemberRepository);
    }

    public function __invoke(int $id, string $slug): BinaryFileResponse
    {
        $companyMember = $this->checkAndGetCompanyMember($id, $slug);

        $logo = (string) $companyMember->logoUrl;
        $contentType = self::CONTENT_TYPES[strtolower(pathinfo($logo, PATHINFO_EXTENSION))] ?? null;

        if ($contentType === null || basename($logo) !== $logo) {
            throw $this->createNotFoundException();
        }

        $filepath = $this->storageDir . DIRECTORY_SEPARATOR . $logo;

        if (false === is_file($filepath)) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($filepath);
        $response->headers->set('Content-Type', $contentType);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
