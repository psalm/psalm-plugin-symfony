<?php // A header the server set on the response and read back is not input

namespace HeaderTainting\HeaderServerSetResponseReadBackNotInput;

use Symfony\Component\HttpFoundation\Response;

final class ClientHintsListener
{
    public function __invoke(Response $response): Response
    {
        $policy = $response->headers->get('Permissions-Policy');
        $response->headers->set('Permissions-Policy', ($policy === null ? '' : $policy.', ').'ch-dpr=(self)');

        return $response;
    }
}
