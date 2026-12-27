<?php // Input in the headers that a response is made with is reported

namespace Taints\ResponseHeaders\InputInConstructorIsReported;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportController extends AbstractController
{
    public function __invoke(Request $request): Response
    {
        $input = (string) $request->query->get('input');

        new Response('', 200, ['Content-Type' => $input]); // error: TaintedHeader
        new BinaryFileResponse('/var/exports/report.pdf', 200, ['Content-Type' => $input]); // error: TaintedHeader
        new JsonResponse([], 200, ['Content-Type' => $input]); // error: TaintedHeader
        JsonResponse::fromJsonString('[]', 200, ['Content-Type' => $input]); // error: TaintedHeader
        new RedirectResponse('/dashboard', 302, ['Content-Type' => $input]); // error: TaintedHeader
        new StreamedResponse(null, 200, ['Content-Type' => $input]); // error: TaintedHeader

        // An integer has no line breaks, and the server chooses the others
        new Response('', 200, ['X-Page' => (int) $input]);
        new Response('', 200, ['Content-Type' => 'text/csv']);
        new JsonResponse([], 200, ['X-Rate-Limit' => 'none']);

        // The shortcut of a controller
        return $this->json([], 200, ['Content-Type' => $input]); // error: TaintedHeader
    }
}
