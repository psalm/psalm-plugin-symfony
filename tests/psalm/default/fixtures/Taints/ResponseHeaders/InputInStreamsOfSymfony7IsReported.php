<?php // Input in the headers of the responses that stream chunks or events is reported

// psalm-tester: requires symfony/http-foundation >=7

namespace Taints\ResponseHeaders\InputInStreamsOfSymfony7IsReported;

use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

function chunks(Request $request): StreamedResponse
{
    return new StreamedResponse(
        callbackOrChunks: ['id;name', "\n", '1;Ada'],
        headers: ['Content-Type' => (string) $request->query->get('type')], // error: TaintedHeader
    );
}

function events(Request $request): EventStreamResponse
{
    // error: TaintedHeader
    return new EventStreamResponse(null, 200, ['X-Channel' => (string) $request->query->get('channel')]);
}
