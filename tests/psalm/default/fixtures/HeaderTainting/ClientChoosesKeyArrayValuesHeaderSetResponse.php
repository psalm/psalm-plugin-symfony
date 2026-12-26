<?php // The client chooses the key of an array of values of a header set on the response (known limitation)

namespace HeaderTainting\ClientChoosesKeyArrayValuesHeaderSetResponse;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CorsController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('');
        $response->headers->set('Vary', [(string) $request->query->get('vary') => 'Accept']); // error: TaintedHeader

        return $response;
    }
}
