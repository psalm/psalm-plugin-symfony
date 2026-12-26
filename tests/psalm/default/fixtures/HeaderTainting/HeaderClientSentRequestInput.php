<?php // A header the client sent with the request is input

namespace HeaderTainting\HeaderClientSentRequestInput;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class LocaleController
{
    public function __invoke(Request $request): Response
    {
        // error: TaintedHeader
        return new Response('', 200, ['Content-Language' => (string) $request->headers->get('Accept-Language')]);
    }
}
