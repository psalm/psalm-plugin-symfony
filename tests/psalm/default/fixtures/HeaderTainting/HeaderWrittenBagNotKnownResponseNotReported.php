<?php // A header written to a bag that is not known to be that of a response is not reported

namespace HeaderTainting\HeaderWrittenBagNotKnownResponseNotReported;

use Symfony\Component\HttpFoundation\HeaderBag;
use Symfony\Component\HttpFoundation\Request;

final class TokenListener
{
    public function __invoke(Request $request, HeaderBag $headers): void
    {
        $headers->set('Authorization', 'Bearer ' . (string) $request->query->get('token'));
    }
}
