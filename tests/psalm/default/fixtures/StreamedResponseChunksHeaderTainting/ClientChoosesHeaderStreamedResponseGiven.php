<?php // The client chooses a header of a StreamedResponse given its chunks by name

// psalm-tester: requires symfony/http-foundation >=7

namespace StreamedResponseChunksHeaderTainting\ClientChoosesHeaderStreamedResponseGiven;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportController
{
    public function __invoke(Request $request): StreamedResponse
    {
        return new StreamedResponse(
            callbackOrChunks: ['id;name', "\n", '1;Ada'],
            headers: ['Content-Type' => (string) $request->query->get('type')], // error: TaintedHeader
        );
    }
}
