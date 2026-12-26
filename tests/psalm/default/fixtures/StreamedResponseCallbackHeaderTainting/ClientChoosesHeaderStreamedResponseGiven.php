<?php // The client chooses a header of a StreamedResponse given its callback by name

// psalm-tester: requires symfony/http-foundation <7

namespace StreamedResponseCallbackHeaderTainting\ClientChoosesHeaderStreamedResponseGiven;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportController
{
    public function __invoke(Request $request): StreamedResponse
    {
        return new StreamedResponse(
            callback: static function (): void {
                echo 'id;name';
            },
            headers: ['Content-Type' => (string) $request->query->get('type')], // error: TaintedHeader
        );
    }
}
