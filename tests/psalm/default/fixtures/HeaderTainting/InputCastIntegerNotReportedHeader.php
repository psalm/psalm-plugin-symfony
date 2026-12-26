<?php // Input cast to an integer is not reported as a header

namespace HeaderTainting\InputCastIntegerNotReportedHeader;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $page = (int) $request->query->get('page');
        $response = new Response('', 200, ['X-Page' => $page]);
        $response->headers->set('X-Next-Page', (string) ($page + 1));

        return $response;
    }
}
