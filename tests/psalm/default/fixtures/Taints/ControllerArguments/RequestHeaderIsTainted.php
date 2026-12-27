<?php // An argument that a controller gets from a header of the request is tainted

// psalm-tester: requires symfony/http-kernel >=8

namespace Taints\ControllerArguments\RequestHeaderIsTainted;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestHeader;

final class PostController
{
    public function show(#[MapRequestHeader] string $referer): Response
    {
        return new Response($referer); // error: TaintedHtml
    }
}
