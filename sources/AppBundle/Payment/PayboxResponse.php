<?php

declare(strict_types=1);

namespace AppBundle\Payment;

class PayboxResponse
{
    public const string STATUS_SUCCESS = '00000';

    public const string STATUS_CANCELED = '';

    public const string STATUS_ERROR = '';

    public const string STATUS_DUPLICATE = '00015';

    /**
     * Statut interne : retour dont la signature Paybox n'a pas pu être vérifiée
     */
    public const string STATUS_UNVERIFIED = 'unverified';

    /**
     * @param string $cmd
     * @param string $status
     * @param int $total
     * @param string $authorizationId
     * @param string $transactionId
     */
    public function __construct(
        private $cmd,
        private $status,
        private $total,
        private $authorizationId,
        private $transactionId,
    ) {}

    /**
     * Réponse à afficher quand la signature du retour Paybox est absente ou invalide :
     * elle n'est jamais considérée comme un paiement réussi.
     */
    public static function unverified(string $cmd): self
    {
        return new self($cmd, self::STATUS_UNVERIFIED, 0, '', '');
    }

    /**
     * @return string
     */
    public function getCmd()
    {
        return $this->cmd;
    }

    /**
     * @return string
     */
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * @return int
     */
    public function getTotal()
    {
        return $this->total;
    }

    /**
     * @return string
     */
    public function getAuthorizationId()
    {
        return $this->authorizationId;
    }

    /**
     * @return string
     */
    public function getTransactionId()
    {
        return $this->transactionId;
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    public function isErrorCode(): bool
    {
        return str_starts_with($this->status, '001');
    }
}
