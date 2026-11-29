<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\SlackMembers;

use AppBundle\Slack\UsersChecker;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBRES_READER')]
class CheckMembersAction
{
    public function __construct(
        private readonly UsersChecker $usersChecker,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(): Response
    {
        $error = null;

        try {
            $results = $this->usersChecker->checkUsersValidity();
        } catch (\RuntimeException $e) {
            $results = [];
            $error = $e->getMessage();
            $this->logger->error('Vérification des membres Slack impossible', ['exception' => $e]);
        }

        return new Response($this->twig->render('admin/slackmembers/index.html.twig', [
            'title' => 'Slack membres',
            'techletters' => [],
            'results' => $results,
            'error' => $error,
        ]));
    }
}
