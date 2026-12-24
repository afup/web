<?php

declare(strict_types=1);

namespace AppBundle\MembershipFee;

use AppBundle\Association\MemberType;
use AppBundle\Controller\Admin\Membership\MembershipFeePayment;
use AppBundle\MembershipFee\Entity\Cotisation;

class OnlinePaymentHandler
{
    public function __construct(private readonly MembershipFeeService $membershipFeeService) {}

    /**
     * @return array{type: int, id: int}
     */
    public function getAccountFromCmd(string $cmd): array
    {
        $arr = explode('-', $cmd, 5);
        // Depuis une facture : $cmd=FCOTIS-2023-202
        if (3 === count($arr)) {
            return ['type' => MemberType::MemberCompany->value, 'id' => (int) $arr[2]];
        }

        // Depuis une cotisation : $cmd=C2023-211120232237-0-5-PAUL-431
        [$ref, $date, $memberType, $memberId, $stuff] = $arr;

        return ['type' => (int) $memberType, 'id' => (int) $memberId];
    }

    /**
     * @param float $total Montant réglé en euros, tel que retourné par Paybox
     *
     * @return bool true si le règlement a été enregistré
     */
    public function validerReglementEnLigne(string $cmd, float $total, string $autorisation, string $transaction): bool
    {
        $reference = substr($cmd, 0, strlen($cmd) - 4);
        $verif = substr($cmd, strlen($cmd) - 3, strlen($cmd));

        if (str_starts_with($cmd, 'F')) {
            // This is an invoice ==> we dont have to create a new cotisation, just update the existing one
            $invoiceNumber = substr($cmd, 1);
            $cotisation = $this->membershipFeeService->getByInvoice($invoiceNumber);

            if (!$cotisation instanceof Cotisation || !$this->isExpectedInvoiceAmount($cotisation, $total)) {
                return false;
            }

            return $this->membershipFeeService->updatePayment(
                $cotisation->id,
                MembershipFeePayment::OnlinePayment,
                "autorisation : " . $autorisation . " / transaction : " . $transaction,
            );
        } elseif (substr(md5($reference), -3) === strtolower($verif) && !$this->membershipFeeService->isAlreadyPaid($cmd)) {
            [$ref, $date, $typePersonne, $idPersonne, $reste] = explode('-', $cmd, 5);
            $dateDebut = mktime(0, 0, 0, (int) substr($date, 2, 2), (int) substr($date, 0, 2), (int) substr($date, 4, 4));

            $cotisation = $this->membershipFeeService->getLatestByUserTypeAndId(MemberType::from((int) $typePersonne), (int) $idPersonne);
            $dateFinPrecedente = !$cotisation instanceof Cotisation ? 0 : $cotisation->dateFin->getTimestamp();

            if ($dateFinPrecedente > 0) {
                $dateDebut = strtotime('+1day', $dateFinPrecedente);
            }

            $dateFin = $this->membershipFeeService->getNextSubscriptionExpiration($cotisation)->getTimestamp();
            $this->membershipFeeService->ajouter(
                MemberType::from((int) $typePersonne),
                (int) $idPersonne,
                $total,
                MembershipFeePayment::OnlinePayment->value,
                $cmd,
                $dateDebut,
                $dateFin,
                "autorisation : " . $autorisation . " / transaction : " . $transaction,
            );

            return true;
        }

        return false;
    }

    /**
     * Le montant demandé à Paybox pour une facture est calculé par PayboxFactory::createPayboxForSubscription(),
     * en euros entiers (cast en int du montant avant passage en centimes).
     */
    private function isExpectedInvoiceAmount(Cotisation $cotisation, float $total): bool
    {
        if ($cotisation->montant === null) {
            return false;
        }

        $paidInCents = (int) round($total * 100);
        $expectedInCents = (int) $cotisation->montant * 100;

        return $paidInCents === $expectedInCents;
    }
}
