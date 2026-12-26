<?php // The client chooses a header through the constructor of a response | new Response('', 200, $headers)

namespace HeaderTainting\ClientChoosesHeaderThroughConstructorResponse\NewResponse200Headers;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $headers = ['Content-Type' => (string) $request->query->get('type')];

        return new Response('', 200, $headers); // error: TaintedHeader
    }
}
