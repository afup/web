<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Payment;

use AppBundle\Accounting\Entity\Invoicing;
use AppBundle\Accounting\Entity\Repository\InvoicingRepository;
use AppBundle\Accounting\InvoicingPaymentStatus;
use AppBundle\Payment\PayboxBilling;
use AppBundle\Payment\PayboxFactory;
use AppBundle\Twig\ViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Attribute\IsSignatureValid;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[IsSignatureValid]
class InvoiceAction extends AbstractController
{
    public function __construct(
        private readonly ViewRenderer $view,
        private readonly InvoicingRepository $invoicingRepository,
        private readonly PayboxFactory $payboxFactory,
        private readonly UriSigner $uriSigner,
    ) {}

    public function __invoke(Request $request): Response
    {
        $invoice = $this->invoicingRepository->getById($request->query->getInt('ref'));
        if (!$invoice) {
            throw $this->createNotFoundException('Facture inexistante');
        }

        $paybox = null;
        if ($invoice->etatPaiement === InvoicingPaymentStatus::Waiting) {
            $paybox = $this->buildPaybox($invoice);
        }

        return $this->view->render('site/payment/invoice.html.twig', [
            'invoice_number' => $invoice->numeroFacture,
            'ref' => $invoice->id,
            'paybox' => $paybox,
        ]);
    }

    private function buildPaybox(Invoicing $invoice): string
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
            ->setUrlRetourEffectue($this->generateReturnUrl($invoice, 'success'))
            ->setUrlRetourAnnule($this->generateReturnUrl($invoice, 'canceled'))
            ->setUrlRetourRefuse($this->generateReturnUrl($invoice, 'refused'))
            ->setUrlRetourErreur($this->generateReturnUrl($invoice, 'error'))
        ;

        $payboxBilling = new PayboxBilling($invoice->prenom, $invoice->nom, $invoice->adresse, $invoice->codePostal, $invoice->ville, $invoice->idPays);

        return $paybox->generate(new \DateTime(), $payboxBilling);
    }

    private function generateReturnUrl(Invoicing $invoice, string $type): string
    {
        return $this->uriSigner->sign($this->generateUrl('payment_invoice_redirect', [
            'type' => $type,
            'ref' => $invoice->id,
        ], UrlGeneratorInterface::ABSOLUTE_URL));
    }
}
