<?php // A word read from a request bag is a column of an SQL query, outside of its quotes

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\WordReadRequestBagColumnSQLQueryOutsideQuotes;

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
        $db->query('SELECT name FROM users ORDER BY '.$request->query->getAlpha('sort')); // error: TaintedSql

        return new Response();
    }
}
