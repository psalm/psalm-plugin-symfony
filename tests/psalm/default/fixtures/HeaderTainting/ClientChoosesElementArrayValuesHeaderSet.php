<?php // The client chooses an element of an array of values of a header set on the response

namespace HeaderTainting\ClientChoosesElementArrayValuesHeaderSet;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CorsController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('');
        $response->headers->set('Vary', ['Accept', (string) $request->query->get('vary')]); // error: TaintedHeader

        return $response;
    }
}
