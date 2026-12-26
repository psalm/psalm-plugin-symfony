<?php // The body of the request is printed in the body of a Response object

namespace RequestBodyAndUploadTainting\BodyRequestPrintedBodyResponseObject;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response($request->getContent()); // error: TaintedHtml
    }
}
