<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Payment;

use AppBundle\Accounting\Entity\Repository\InvoicingRepository;
use AppBundle\Accounting\InvoicingPdfGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\IsSignatureValid;

#[IsSignatureValid]
class InvoiceDownloadAction extends AbstractController
{
    public function __construct(
        private readonly InvoicingPdfGenerator $pdfGenerator,
        private readonly InvoicingRepository $invoicingRepository,
    ) {}

    public function __invoke(Request $request): Response
    {
        $invoice = $this->invoicingRepository->getById($request->query->getInt('ref'));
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
