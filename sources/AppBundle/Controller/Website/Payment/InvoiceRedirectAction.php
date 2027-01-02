<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Payment;

use AppBundle\Accounting\Entity\Repository\InvoicingRepository;
use AppBundle\Payment\PayboxResponseFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class InvoiceRedirectAction extends AbstractController
{
    public function __construct(
        private readonly InvoicingRepository $invoicingRepository,
        private readonly UriSigner $uriSigner,
        private readonly PayboxResponseFactory $payboxResponseFactory,
    ) {}

    public function __invoke(Request $request, string $type = 'success'): RedirectResponse
    {
        // Paybox ajoute ses propres paramètres à l'URL de retour : `#[IsSignatureValid]` la refuserait.
        // On vérifie donc la signature sur l'URL telle qu'on l'a générée, sans ces paramètres.
        $signedUrl = $this->generateUrl('payment_invoice_redirect', [
            'type' => $type,
            'ref' => $request->query->getString('ref'),
            '_hash' => $request->query->getString('_hash'),
        ], UrlGeneratorInterface::ABSOLUTE_URL);
        if (!$this->uriSigner->check($signedUrl)) {
            throw $this->createNotFoundException('Facture inexistante');
        }

        $invoice = $this->invoicingRepository->getById($request->query->getInt('ref'));
        if ($invoice === null) {
            throw $this->createNotFoundException('Facture inexistante');
        }

        $payboxResponse = $this->payboxResponseFactory->createForReturnPage($request);
        if ($payboxResponse->isSuccessful() && $payboxResponse->getCmd() === $invoice->numeroFacture) {
            $this->addFlash('success', "Le paiement de votre facture s'est bien passé, merci.");
        } elseif ($type === 'refused') {
            $this->addFlash('error', "Votre paiement a été refusé.\n Aucun montant n'a été prélevé.");
        } elseif ($type === 'canceled') {
            $this->addFlash('error', "Votre paiement a été annulé.\n Aucun montant n'a été prélevé.");
        } else {
            $this->addFlash('error', "Il y a eu une erreur lors de l'enregistrement de paiement.");
        }

        return $this->redirect($this->uriSigner->sign(
            $this->generateUrl('payment_invoice', ['ref' => $invoice->id], UrlGeneratorInterface::ABSOLUTE_URL),
        ));
    }
}
