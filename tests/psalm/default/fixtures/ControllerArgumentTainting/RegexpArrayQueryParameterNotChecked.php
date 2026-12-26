<?php // The regexp of an array query parameter is not checked

namespace ControllerArgumentTainting\RegexpArrayQueryParameterNotChecked;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class PostController
{
    public function show(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] array $tags): Response
    {
        return new Response((string) ($tags['a'] ?? '')); // error: TaintedHtml
    }
}
