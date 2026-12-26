<?php // A header written to the request is not sent to the client | add(['Authorization' => 'Bearer ' . (string) $request->query->get('token')])

namespace HeaderTainting\HeaderWrittenRequestNotSentClient\AddAuthorizationBearerString;

use Symfony\Component\HttpFoundation\Request;

final class TokenListener
{
    public function __invoke(Request $request): void
    {
        $request->headers->add(['Authorization' => 'Bearer ' . (string) $request->query->get('token')]);
    }
}
