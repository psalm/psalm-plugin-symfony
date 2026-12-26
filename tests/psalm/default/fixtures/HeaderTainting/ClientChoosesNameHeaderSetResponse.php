<?php // The client chooses the name of a header set on the response

namespace HeaderTainting\ClientChoosesNameHeaderSetResponse;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CorsController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('');
        $response->headers->set((string) $request->query->get('header'), 'yes'); // error: TaintedHeader

        return $response;
    }
}
