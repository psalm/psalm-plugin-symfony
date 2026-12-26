<?php // Input in the headers of a StreamedResponse is reported next to its callback given by name

// psalm-tester: requires symfony/http-foundation <7

namespace Taints\ResponseHeaders\InputInStreamedResponseOfCallbackIsReported;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

function export(Request $request): StreamedResponse
{
    return new StreamedResponse(
        callback: static function (): void {
            echo 'id;name';
        },
        headers: ['Content-Type' => (string) $request->query->get('type')], // error: TaintedHeader
    );
}
