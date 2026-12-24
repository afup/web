<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Membership;

use AppBundle\Controller\Admin\Membership\MembershipFeePaymentStatus;
use AppBundle\MembershipFee\MembershipFeeService;
use AppBundle\MembershipFee\MembershipFeeMailer;
use AppBundle\MembershipFee\OnlinePaymentHandler;
use AppBundle\Association\Event\NewMemberEvent;
use AppBundle\Association\MemberType;
use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\AuditLog\Audit;
use AppBundle\MembershipFee\Entity\Cotisation;
use AppBundle\Payment\PayboxInvalidSignatureException;
use AppBundle\Payment\PayboxResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class PayboxCallbackAction
{
    public function __construct(
        private EventDispatcherInterface $eventDispatcher,
        private UserRepository $userRepository,
        private MembershipFeeService $membershipFeeService,
        private OnlinePaymentHandler $onlinePaymentHandler,
        private MembershipFeeMailer $membershipFeeMailer,
        private Audit $audit,
        private PayboxResponseFactory $payboxResponseFactory,
        private LoggerInterface $logger,
    ) {}

    public function __invoke(Request $request): Response
    {
        try {
            $payboxResponse = $this->payboxResponseFactory->createFromSignedRequest($request);
        } catch (PayboxInvalidSignatureException) {
            $this->logger->warning('Paybox: retour de paiement de cotisation refusé, signature invalide');

            return new Response('', Response::HTTP_FORBIDDEN);
        }

        $status = $payboxResponse->getStatus();

        $etat = MembershipFeePaymentStatus::Error;

        if ($status === '00000') {
            $etat = MembershipFeePaymentStatus::Paid;
        } elseif ($status === '00015') {
            // Designe un paiement deja effectue : on a surement deja eu le retour donc on s'arrete
            return new Response();
        } elseif ($status === '00117') {
            $etat = MembershipFeePaymentStatus::Cancelled;
        } elseif (str_starts_with($status, '001')) {
            $etat = MembershipFeePaymentStatus::Rejected;
        }

        $cmd = $payboxResponse->getCmd();

        $cleanedCmd = $cmd;
        // cf payboxfactory, on a un suffixe pour gérer l'unicité et éviter une erreur "An error occurred while creating or updating row in fappel"
        $suffixPos = strpos($cleanedCmd, '__');
        if (false !== $suffixPos) {
            $cleanedCmd = substr($cleanedCmd, 0, $suffixPos);
        }

        if ($etat == MembershipFeePaymentStatus::Paid) {
            $account = $this->onlinePaymentHandler->getAccountFromCmd($cleanedCmd);
            $lastCotisation = $this->membershipFeeService->getLatestByUserTypeAndId(MemberType::from($account['type']), $account['id']);

            $total = round($payboxResponse->getTotal() / 100, 2);

            if (!$this->onlinePaymentHandler->validerReglementEnLigne($cleanedCmd, $total, $payboxResponse->getAuthorizationId(), $payboxResponse->getTransactionId())) {
                $this->logger->warning('Paybox: le règlement en ligne de la cotisation n\'a pas été enregistré', ['cmd' => $cleanedCmd]);

                return new Response();
            }

            if (!$lastCotisation instanceof Cotisation && $account['type'] == MemberType::MemberPhysical->value) {
                $user = $this->userRepository->get($account['id']);
                $this->eventDispatcher->dispatch(new NewMemberEvent($user));
            }

            $this->membershipFeeMailer->notifierReglementEnLigneAuTresorier($cleanedCmd, $total, $payboxResponse->getAuthorizationId(), $payboxResponse->getTransactionId());
            $this->audit->log("Ajout de la cotisation " . $cleanedCmd . " via Paybox.");
        }
        return new Response();
    }
}
