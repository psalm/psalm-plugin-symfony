<?php // A header given as an argument is displayed

// psalm-tester: requires symfony/http-kernel >=8

namespace ControllerHeaderArgumentTainting\HeaderGivenArgumentDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestHeader;

final class PostController
{
    public function show(#[MapRequestHeader] string $referer): Response
    {
        return new Response($referer); // error: TaintedHtml
    }
}
