<?php // The client chooses a header through the constructor of a StreamedJsonResponse

// psalm-tester: requires symfony/http-foundation >=6

namespace StreamedJsonResponseHeaderTainting\ClientChoosesHeaderThroughConstructor;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedJsonResponse;

final class ExportController
{
    public function __invoke(Request $request): StreamedJsonResponse
    {
        // error: TaintedHeader
        return new StreamedJsonResponse(['items' => []], 200, ['Content-Type' => (string) $request->query->get('type')]);
    }
}
