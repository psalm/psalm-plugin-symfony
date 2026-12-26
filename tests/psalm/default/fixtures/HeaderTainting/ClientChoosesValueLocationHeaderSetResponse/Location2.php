<?php // The client chooses the value of a Location header set on the response | location

namespace HeaderTainting\ClientChoosesValueLocationHeaderSetResponse\Location2;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class LoginController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('', 302);
        $response->headers->set('location', (string) $request->query->get('next')); // error: TaintedHeader

        return $response;
    }
}
