<?php // The client chooses a header through the constructor of a response | new StreamedResponse(null, 200, $headers)

namespace HeaderTainting\ClientChoosesHeaderThroughConstructorResponse\NewStreamedResponseNull200;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $headers = ['Content-Type' => (string) $request->query->get('type')];

        return new StreamedResponse(null, 200, $headers); // error: TaintedHeader
    }
}
