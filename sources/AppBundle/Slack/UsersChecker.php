<?php

declare(strict_types=1);

namespace AppBundle\Slack;

use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\Slack\Enum\MemberCheckReason;
use CCMBenchmark\Ting\Query\QueryException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

class UsersChecker
{
    public const string SUBSCRIPTION_DELAY = '+15 days';

    public function __construct(
        private readonly UsersClient $usersClient,
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * Retourne la liste des utilisateurs devant être supprimé du slack membre,
     * avec la raison de leur présence dans la liste (reason).
     *
     * @return list<array{slack_username: mixed, slack_realname: mixed, slack_email: string, user_found: bool, afup_last_subscription: ?\DateTimeImmutable, afup_user_id: mixed, reason: MemberCheckReason}>
     *
     * @throws QueryException
     * @throws \RuntimeException si l'API Slack ne peut pas être interrogée
     */
    public function checkUsersValidity(): array
    {
        $result = [];
        $cursor = '';
        $today = new \DateTimeImmutable();
        do {
            //Récupère une page d'utilisateur dans Slack
            $page = $this->usersClient->loadPage($cursor);
            foreach ($page['members'] ?? [] as $user) {
                // Ne traite pas les utilisateurs sans adresse courriel ou supprimé
                if (!isset($user['profile']['email']) || $user['deleted'] === true || $user['is_admin'] === true) {
                    continue;
                }
                $email = $user['profile']['email'];
                if (!is_string($email)) {
                    continue;
                }
                $userInfo = [
                    'slack_username' => $user['name'],
                    'slack_realname' => $user['real_name'],
                    'slack_email' => $email,
                    'user_found' => false,
                    'afup_last_subscription' => null,
                    'afup_user_id' => null,
                ];
                //Vérification de l'utilisateur Slack dans la base du site
                try {
                    $userDb = $this->userRepository->loadUserByEmailOrAlternateEmail($email);
                    $userInfo['afup_last_subscription'] = $userDb->getLastSubscription();
                    $userInfo['afup_user_id'] = $userDb->getId();
                    $userInfo['user_found'] = true;

                    $lastSubscription = $userDb->getLastSubscription();

                    if (null === $lastSubscription) {
                        $userInfo['reason'] = MemberCheckReason::NoSubscription;
                        $result[] = $userInfo;
                    } else {
                        //Issue 1133 : on n'ajoute que les utilisateurs dont la date de fin de souscription est dépassée de 15 jours.
                        //Ca revient à tester si la date d'aujourd'hui est supérieure à la date de fin de souscription + 15 jours
                        $dateAlarm = clone $lastSubscription;
                        $dateAlarm = $dateAlarm->modify(self::SUBSCRIPTION_DELAY);

                        if ($dateAlarm < $today) {
                            //Utilisateur inactif ou sans souscription : a supprimer
                            $userInfo['reason'] = MemberCheckReason::Expired;
                            $result[] = $userInfo;
                        }
                    }
                } catch (UserNotFoundException) {
                    //User Not found ! A supprimer de slack !
                    $userInfo['reason'] = MemberCheckReason::NotFound;
                    $result[] = $userInfo;
                }
            }
            //Récupère le curseur pour la page suivante
            $cursor = $page['response_metadata']['next_cursor'] ?? '';
        } while ($cursor !== '');
        return $result;
    }
}
