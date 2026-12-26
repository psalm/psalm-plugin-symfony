<?php // An argument that a controller gets from a query parameter is tainted, unless its regexp lets no taint through

namespace Taints\ControllerArguments\QueryParametersAreTainted;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController
{
    public function string(#[MapQueryParameter] string $q): Response
    {
        return new Response($q); // error: TaintedHtml
    }

    public function item(#[MapQueryParameter] array $tags): Response
    {
        return new Response((string) ($tags['a'] ?? '')); // error: TaintedHtml
    }

    // Symfony does not call a private method
    private function helper(#[MapQueryParameter] string $q): Response
    {
        return new Response($q);
    }

    public function index(): Response
    {
        return $this->helper('safe');
    }

    // Symfony checks the regexp, unless there is another filter
    public function regexp(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
    {
        return new Response($q);
    }

    public function regexpFilter(#[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
    {
        return new Response($q);
    }

    public function otherFilter(#[MapQueryParameter(filter: \FILTER_SANITIZE_URL, options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
    {
        return new Response($q); // error: TaintedHtml
    }

    // It does not check the regexp of an array
    public function regexpOfArray(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] array $tags): Response
    {
        return new Response((string) ($tags['a'] ?? '')); // error: TaintedHtml
    }

    // Without the query parameter, an optional argument gets the path parameter of its name, which has no requirement
    #[Route('/{q}')]
    public function optional(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] ?string $q): Response
    {
        return new Response($q ?? ''); // error: TaintedHtml
    }

    #[Route('/{q}')]
    public function required(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
    {
        return new Response($q);
    }
}
