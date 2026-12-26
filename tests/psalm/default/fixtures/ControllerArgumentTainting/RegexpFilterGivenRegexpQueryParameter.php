<?php // The regexp filter is given with the regexp of a query parameter

namespace ControllerArgumentTainting\RegexpFilterGivenRegexpQueryParameter;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class PostController
{
    public function show(#[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
    {
        return new Response($q);
    }
}
