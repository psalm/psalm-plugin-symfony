<?php // A Location header to a fixed path with an encoded query value is not reported

namespace HeaderTainting\LocationHeaderFixedPathEncodedQueryValueNot;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class AccountController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('', 302);
        $response->headers->set('Location', '/account?tab=' . rawurlencode((string) $request->query->get('tab')));

        return $response;
    }
}
