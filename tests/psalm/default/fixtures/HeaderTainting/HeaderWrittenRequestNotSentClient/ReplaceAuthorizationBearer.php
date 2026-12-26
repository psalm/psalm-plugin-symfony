<?php // A header written to the request is not sent to the client | replace(['Authorization' => 'Bearer ' . (string) $request->query->get('token')])

namespace HeaderTainting\HeaderWrittenRequestNotSentClient\ReplaceAuthorizationBearer;

use Symfony\Component\HttpFoundation\Request;

final class TokenListener
{
    public function __invoke(Request $request): void
    {
        $request->headers->replace(['Authorization' => 'Bearer ' . (string) $request->query->get('token')]);
    }
}
