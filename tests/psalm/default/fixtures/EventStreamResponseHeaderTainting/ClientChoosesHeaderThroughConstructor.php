<?php // The client chooses a header through the constructor of an EventStreamResponse

// psalm-tester: requires symfony/http-foundation >=7

namespace EventStreamResponseHeaderTainting\ClientChoosesHeaderThroughConstructor;

use Symfony\Component\HttpFoundation\EventStreamResponse;
use Symfony\Component\HttpFoundation\Request;

final class NotificationController
{
    public function __invoke(Request $request): EventStreamResponse
    {
        // error: TaintedHeader
        return new EventStreamResponse(null, 200, ['X-Channel' => (string) $request->query->get('channel')]);
    }
}
