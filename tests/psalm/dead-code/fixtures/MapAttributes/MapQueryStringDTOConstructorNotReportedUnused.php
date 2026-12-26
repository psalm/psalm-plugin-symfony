<?php // MapQueryString DTO constructor is not reported as unused

namespace MapAttributes\MapQueryStringDTOConstructorNotReportedUnused;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final class SearchQuery
{
    public function __construct(public readonly string $q = '') {}
}

final class SearchController
{
    #[Route('/search')]
    public function search(#[MapQueryString] SearchQuery $query): Response
    {
        return new Response(htmlspecialchars($query->q, ENT_QUOTES));
    }
}
