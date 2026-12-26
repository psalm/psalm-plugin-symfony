<?php // The client chooses a header through the constructor of a response | new BinaryFileResponse('/var/exports/report.pdf', 200, $headers)

namespace HeaderTainting\ClientChoosesHeaderThroughConstructorResponse\NewBinaryFileResponseVar;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $headers = ['Content-Type' => (string) $request->query->get('type')];

        return new BinaryFileResponse('/var/exports/report.pdf', 200, $headers); // error: TaintedHeader
    }
}
