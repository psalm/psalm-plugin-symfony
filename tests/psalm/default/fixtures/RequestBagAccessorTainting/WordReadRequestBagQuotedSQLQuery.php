<?php // A word read from a request bag is quoted in an SQL query

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\WordReadRequestBagQuotedSQLQuery;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

enum Status: string
{
    case Draft = 'draft';
}

final class MyController
{
    public function __invoke(Request $request, \mysqli $db): Response
    {
        $db->query("SELECT name FROM users WHERE name = '".$request->query->getAlpha('name')."'");

        return new Response();
    }
}
