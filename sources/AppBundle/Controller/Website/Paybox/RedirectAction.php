<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Paybox;

use AppBundle\Payment\PayboxResponseFactory;
use AppBundle\Twig\ViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class RedirectAction extends AbstractController
{
    public function __construct(
        private readonly ViewRenderer $view,
        private readonly PayboxResponseFactory $payboxResponseFactory,
    ) {}

    public function __invoke(Request $request, string $type = 'success'): Response
    {
        $payboxResponse = $this->payboxResponseFactory->createForReturnPage($request);

        return $this->view->render('site/company_membership/paybox_redirect.html.twig', [
            'payboxResponse' => $payboxResponse,
            'status' => $request->query->get('status'),
            'return_type' => $type,
        ]);
    }
}
