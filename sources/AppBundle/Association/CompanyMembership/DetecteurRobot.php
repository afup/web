<?php

declare(strict_types=1);

namespace AppBundle\Association\CompanyMembership;

use Jaybizzle\CrawlerDetect\CrawlerDetect;

/**
 * Reconnaît les robots à leur User-Agent, pour ne pas compter leurs passages comme des clics.
 */
final readonly class DetecteurRobot
{
    public function __construct(
        // Compile ses expressions régulières à la construction : une seule instance sert pour toutes les détections.
        private CrawlerDetect $crawlerDetect = new CrawlerDetect(),
    ) {}

    public function isRobot(?string $userAgent): bool
    {
        // Un navigateur envoie toujours un User-Agent ; CrawlerDetect ne compte pas son absence comme un robot.
        if (null === $userAgent || '' === trim($userAgent)) {
            return true;
        }

        return $this->crawlerDetect->isCrawler($userAgent);
    }
}
