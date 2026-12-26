<?php // A header written to the request is not sent to the client | set('Authorization', 'Bearer ' . (string) $request->query->get('token'))

namespace HeaderTainting\HeaderWrittenRequestNotSentClient\SetAuthorizationBearerString;

use Symfony\Component\HttpFoundation\Request;

final class TokenListener
{
    public function __invoke(Request $request): void
    {
        $request->headers->set('Authorization', 'Bearer ' . (string) $request->query->get('token'));
    }
}
