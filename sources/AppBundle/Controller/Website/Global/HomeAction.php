<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Global;

use AppBundle\Association\CompanyMembership\AnnuaireEntreprisesLoader;
use AppBundle\Event\Entity\Repository\MeetupRepository;
use AppBundle\Event\Model\Repository\EventRepository;
use AppBundle\Site\ArticleImageStorage;
use AppBundle\Site\Entity\Repository\ArticleRepository;
use AppBundle\Twig\ViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class HomeAction extends AbstractController
{
    public function __construct(
        private readonly ViewRenderer $view,
        private readonly ArticleRepository $articleRepository,
        private readonly MeetupRepository $meetupRepository,
        private readonly EventRepository $eventRepository,
        private readonly ArticleImageStorage $articleImageStorage,
        private readonly AnnuaireEntreprisesLoader $annuaireEntreprisesLoader,
    ) {}

    public function __invoke(): Response
    {
        $articles = $this->articleRepository->findListForHome();
        $meetups = $this->meetupRepository->findNextEvents(6);
        $annuaire = $this->annuaireEntreprisesLoader->load();

        return $this->view->render('site/home.html.twig', [
            'articles' => $articles,
            'meetups' => $meetups,
            'lastArticleImageUrl' => $this->articleImageStorage->getUrl($articles[0]) ?? 'images/article-default-image.svg',
            'currentEvent' => $this->eventRepository->getMostRecentEvent(),
            'formations_disponibles' => $annuaire->formationsDisponibles,
            'sponsors' => $annuaire->getSponsors(),
        ]);
    }
}
