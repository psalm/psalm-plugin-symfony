<?php // The client chooses headers added to or replaced on the response | replace

namespace HeaderTainting\ClientChoosesHeadersAddedReplacedResponse\Replace;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $response = new Response('');
        $response->headers->replace(['Content-Type' => (string) $request->query->get('type')]); // error: TaintedHeader

        return $response;
    }
}
