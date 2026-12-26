<?php // The client chooses a header through the constructor of a response | JsonResponse::fromJsonString('[]', 200, $headers)

namespace HeaderTainting\ClientChoosesHeaderThroughConstructorResponse\JsonResponseFromJsonString200;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $headers = ['Content-Type' => (string) $request->query->get('type')];

        return JsonResponse::fromJsonString('[]', 200, $headers); // error: TaintedHeader
    }
}
