<?php // The client chooses the value of a Location header set on the response | Location

namespace HeaderTainting\ClientChoosesValueLocationHeaderSetResponse\Location;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class LoginController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('', 302);
        $response->headers->set('Location', (string) $request->query->get('next')); // error: TaintedHeader

        return $response;
    }
}
