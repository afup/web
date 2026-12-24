<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Payment;

use Afup\Site\Utils\Utils;
use AppBundle\Accounting\Entity\Repository\InvoicingRepository;
use AppBundle\Payment\PayboxResponseFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

class InvoiceRedirectAction extends AbstractController
{
    public function __construct(
        private readonly InvoicingRepository $invoicingRepository,
        private readonly PayboxResponseFactory $payboxResponseFactory,
    ) {}

    public function __invoke(Request $request, string $type = 'success'): RedirectResponse
    {
        $invoiceRef = $request->query->getString('cmd');
        if (!$invoiceRef) {
            throw $this->createNotFoundException('Facture inexistante, ref manquant');
        }
        $invoice = $this->invoicingRepository->findOneBy(['numeroFacture' => $invoiceRef]);
        if ($invoice === null) {
            throw $this->createNotFoundException('Facture inexistante');
        }
        $cryptRef = urlencode(Utils::cryptFromText($invoice->id));

        $payboxResponse = $this->payboxResponseFactory->createForReturnPage($request);
        if ($payboxResponse->isSuccessful()) {
            $this->addFlash('success', "Le paiement de votre facture s'est bien passé, merci.");
        } elseif ($type === 'refused') {
            $this->addFlash('error', "Votre paiement a été refusé.\n Aucun montant n'a été prélevé.");
        } elseif ($type === 'canceled') {
            $this->addFlash('error', "Votre paiement a été annulé.\n Aucun montant n'a été prélevé.");
        } else {
            $this->addFlash('error', "Il y a eu une erreur lors de l'enregistrement de paiement.");
        }

        return $this->redirectToRoute('payment_invoice', ['ref' => $cryptRef]);
    }
}
