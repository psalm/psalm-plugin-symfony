<?php // The client chooses a header through the constructor of the response headers

namespace HeaderTainting\ClientChoosesHeaderThroughConstructorResponseHeaders;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final class CorsController
{
    public function __invoke(Request $request): ResponseHeaderBag
    {
        // error: TaintedHeader
        return new ResponseHeaderBag(['Access-Control-Allow-Origin' => (string) $request->query->get('origin')]);
    }
}
