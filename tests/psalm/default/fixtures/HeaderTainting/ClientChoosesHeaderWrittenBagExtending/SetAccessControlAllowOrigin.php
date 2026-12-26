<?php // The client chooses a header written to a bag extending that of the response headers | set('Access-Control-Allow-Origin', (string) $request->query->get('origin'))

namespace HeaderTainting\ClientChoosesHeaderWrittenBagExtending\SetAccessControlAllowOrigin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final class CorsHeaderBag extends ResponseHeaderBag {}

final class CorsController
{
    public function __invoke(Request $request, CorsHeaderBag $headers): void
    {
        $headers->set('Access-Control-Allow-Origin', (string) $request->query->get('origin')); // error: TaintedHeader
    }
}
