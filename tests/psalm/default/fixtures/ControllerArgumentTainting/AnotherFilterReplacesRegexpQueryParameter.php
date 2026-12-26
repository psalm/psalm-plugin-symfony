<?php // Another filter replaces the regexp of a query parameter

namespace ControllerArgumentTainting\AnotherFilterReplacesRegexpQueryParameter;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class PostController
{
    public function show(#[MapQueryParameter(filter: \FILTER_SANITIZE_URL, options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
    {
        return new Response($q); // error: TaintedHtml
    }
}
