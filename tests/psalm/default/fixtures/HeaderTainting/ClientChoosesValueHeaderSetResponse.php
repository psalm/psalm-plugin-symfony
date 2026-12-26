<?php // The client chooses the value of a header set on the response

namespace HeaderTainting\ClientChoosesValueHeaderSetResponse;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CorsController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('');
        // error: TaintedHeader
        $response->headers->set('Access-Control-Allow-Origin', (string) $request->query->get('origin'));

        return $response;
    }
}
