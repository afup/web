<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Payment;

use AppBundle\Accounting\Entity\Repository\InvoicingRepository;
use AppBundle\Accounting\InvoicingLinkSigner;
use AppBundle\Payment\PayboxResponseFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

class InvoiceRedirectAction extends AbstractController
{
    public function __construct(
        private readonly InvoicingRepository $invoicingRepository,
        private readonly InvoicingLinkSigner $linkSigner,
    ) {}

    public function __invoke(Request $request, string $type = 'success'): RedirectResponse
    {
        $ref = $request->query->getString('ref');
        $invoiceId = $this->linkSigner->verify($ref);
        if ($invoiceId === null) {
            throw $this->createNotFoundException('Facture inexistante');
        }
        $invoice = $this->invoicingRepository->getById($invoiceId);
        if ($invoice === null) {
            throw $this->createNotFoundException('Facture inexistante');
        }

        $payboxResponse = PayboxResponseFactory::createFromRequest($request);
        if ($payboxResponse->isSuccessful() && $payboxResponse->getCmd() === $invoice->numeroFacture) {
            $this->addFlash('success', "Le paiement de votre facture s'est bien passé, merci.");
        } elseif ($type === 'refused') {
            $this->addFlash('error', "Votre paiement a été refusé.\n Aucun montant n'a été prélevé.");
        } elseif ($type === 'canceled') {
            $this->addFlash('error', "Votre paiement a été annulé.\n Aucun montant n'a été prélevé.");
        } elseif ($type === 'error') {
            $this->addFlash('error', "Il y a eu une erreur lors de l'enregistrement de paiement.");
        }

        return $this->redirectToRoute('payment_invoice', ['ref' => $ref]);
    }
}
