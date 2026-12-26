<?php // Headers the server chooses are not reported

namespace HeaderTainting\HeadersServerChoosesNotReported;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('', 200, ['Content-Type' => 'text/csv']);
        $response->headers->set('Content-Language', 'en');
        $response->headers->set('Location', '/exports');
        $response->headers->add(['Cache-Control' => 'no-store']);

        return new JsonResponse([], 200, ['X-Rate-Limit' => 'none']);
    }
}
