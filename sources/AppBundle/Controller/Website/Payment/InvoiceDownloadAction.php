<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Payment;

use AppBundle\Accounting\Entity\Repository\InvoicingRepository;
use AppBundle\Accounting\InvoicingLinkSigner;
use AppBundle\Accounting\InvoicingPdfGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class InvoiceDownloadAction extends AbstractController
{
    public function __construct(
        private readonly InvoicingPdfGenerator $pdfGenerator,
        private readonly InvoicingRepository $invoicingRepository,
        private readonly InvoicingLinkSigner $linkSigner,
    ) {}

    public function __invoke(Request $request): Response
    {
        $invoiceId = $this->linkSigner->verify($request->query->getString('ref'));
        if ($invoiceId === null) {
            throw $this->createNotFoundException('Facture inexistante');
        }
        $invoice = $this->invoicingRepository->getById($invoiceId);
        if (!$invoice) {
            throw $this->createNotFoundException('Facture inexistante');
        }

        $pdf = $this->pdfGenerator->generateInvoice($invoice);
        $response = new Response($pdf);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition('attachment', $this->pdfGenerator->getInvoiceFilename($invoice)));

        return $response;
    }
}
