<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Payment;

use AppBundle\Accounting\Entity\Invoicing;
use AppBundle\Accounting\Entity\Repository\InvoicingRepository;
use AppBundle\Accounting\InvoicingLinkSigner;
use AppBundle\Accounting\InvoicingPaymentStatus;
use AppBundle\Payment\PayboxBilling;
use AppBundle\Payment\PayboxFactory;
use AppBundle\Twig\ViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class InvoiceAction extends AbstractController
{
    public function __construct(
        private readonly ViewRenderer $view,
        private readonly InvoicingRepository $invoicingRepository,
        private readonly PayboxFactory $payboxFactory,
        private readonly InvoicingLinkSigner $linkSigner,
    ) {}

    public function __invoke(Request $request): Response
    {
        $ref = $request->query->getString('ref');
        $id = $this->linkSigner->verify($ref);
        if ($id === null) {
            throw $this->createNotFoundException('Facture inexistante');
        }
        $invoice = $this->invoicingRepository->getById($id);
        if (!$invoice) {
            throw $this->createNotFoundException('Facture inexistante');
        }

        $paybox = null;
        if ($invoice->etatPaiement === InvoicingPaymentStatus::Waiting) {
            $paybox = $this->buildPaybox($invoice, $ref);
        }

        return $this->view->render('site/payment/invoice.html.twig', [
            'invoice_number' => $invoice->numeroFacture,
            'ref' => $ref,
            'paybox' => $paybox,
        ]);
    }

    private function buildPaybox(Invoicing $invoice, string $ref): string
    {
        $amount = 0.0;
        foreach ($invoice->details as $detail) {
            $amount += $detail->quantite * $detail->prixUnitaire * (1 + ($detail->tva / 100));
        }

        $paybox = $this->payboxFactory->getPaybox();
        $paybox
            ->setTotal((int) ($amount * 100))
            ->setCmd($invoice->numeroFacture)
            ->setPorteur($invoice->email)
            ->setUrlRetourEffectue($this->generateUrl('payment_invoice_redirect', ['type' => 'success', 'ref' => $ref], UrlGeneratorInterface::ABSOLUTE_URL))
            ->setUrlRetourAnnule($this->generateUrl('payment_invoice_redirect', ['type' => 'canceled', 'ref' => $ref], UrlGeneratorInterface::ABSOLUTE_URL))
            ->setUrlRetourRefuse($this->generateUrl('payment_invoice_redirect', ['type' => 'refused', 'ref' => $ref], UrlGeneratorInterface::ABSOLUTE_URL))
            ->setUrlRetourErreur($this->generateUrl('payment_invoice_redirect', ['type' => 'error', 'ref' => $ref], UrlGeneratorInterface::ABSOLUTE_URL))
        ;

        $payboxBilling = new PayboxBilling($invoice->prenom, $invoice->nom, $invoice->adresse, $invoice->codePostal, $invoice->ville, $invoice->idPays);

        return $paybox->generate(new \DateTime(), $payboxBilling);
    }
}
