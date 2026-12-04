<?php

declare(strict_types=1);

namespace AppBundle\IntegrationTests\Site\Entity\Repository;

use Afup\Tests\Support\IntegrationTestCase;
use AppBundle\Site\Entity\Article;
use AppBundle\Site\Entity\Repository\ArticleRepository;
use AppBundle\Site\Entity\Rubrique;
use AppBundle\Site\Enum\ArticleEtat;
use Doctrine\ORM\EntityManagerInterface;

final class ArticleRepositoryTest extends IntegrationTestCase
{
    private const int ID_AUTRE_RUBRIQUE = 1;

    public function testFindPublishedActualitesNotNotifiedOnSlack(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $connection = $entityManager->getConnection();
        $connection->insert('afup_site_rubrique', ['id' => Rubrique::ID_RUBRIQUE_ACTUALITES, 'nom' => 'Actualités', 'pagination' => 0]);
        $connection->insert('afup_site_rubrique', ['id' => self::ID_AUTRE_RUBRIQUE, 'nom' => 'Autre', 'pagination' => 0]);

        $articleRepository = self::getContainer()->get(ArticleRepository::class);
        $since = new \DateTimeImmutable('-7 days');

        $this->createArticle('Récente', '-1 day');
        $this->createArticle('Plus ancienne', '-3 days');
        $this->createArticle('Trop ancienne', '-10 days');
        $this->createArticle('Programmée', '+1 day');
        $this->createArticle('Hors ligne', '-1 day', ArticleEtat::HorsLigne);
        $this->createArticle('Autre rubrique', '-1 day', rubriqueId: self::ID_AUTRE_RUBRIQUE);
        $dejaAnnoncee = $this->createArticle('Déjà annoncée', '-2 days');
        $dejaAnnoncee->slackNotifiedAt = new \DateTimeImmutable('-2 days');
        $articleRepository->save($dejaAnnoncee);

        // Du plus ancien au plus récent
        self::assertSame(['Plus ancienne', 'Récente'], array_map(
            static fn(Article $article): ?string => $article->titre,
            $articleRepository->findPublishedActualitesNotNotifiedOnSlack($since),
        ));
    }

    private function createArticle(string $titre, string $datePublication, ArticleEtat $etat = ArticleEtat::EnLigne, int $rubriqueId = Rubrique::ID_RUBRIQUE_ACTUALITES): Article
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $article = new Article();
        $article->titre = $titre;
        $article->raccourci = 'article';
        $article->contenu = 'Contenu';
        $article->rubrique = $entityManager->getReference(Rubrique::class, $rubriqueId);
        $article->datePublication = new \DateTime($datePublication);
        $article->etat = $etat;

        self::getContainer()->get(ArticleRepository::class)->save($article);

        return $article;
    }
}
