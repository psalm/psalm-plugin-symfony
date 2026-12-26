<?php // The client chooses a header through the constructor of a response | new JsonResponse([], 200, $headers)

namespace HeaderTainting\ClientChoosesHeaderThroughConstructorResponse\NewJsonResponse200Headers;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $headers = ['Content-Type' => (string) $request->query->get('type')];

        return new JsonResponse([], 200, $headers); // error: TaintedHeader
    }
}
