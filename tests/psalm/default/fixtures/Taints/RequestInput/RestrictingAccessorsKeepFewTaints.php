<?php // The accessors of a bag that let only words, digits or a known type through keep only the taints these can carry

// psalm-tester: requires symfony/http-foundation >=6

namespace Taints\RequestInput\RestrictingAccessorsKeepFewTaints;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

enum Status: string
{
    case Draft = 'draft';
}

function run(Request $request, \mysqli $db): void
{
    // No HTML
    new Response($request->query->getAlpha('untrusted'));
    new Response($request->query->getAlnum('untrusted'));
    new Response($request->query->getDigits('untrusted'));
    new Response((string) $request->query->getInt('untrusted'));
    new Response($request->query->getBoolean('untrusted') ? 'yes' : 'no');
    new Response($request->query->getEnum('untrusted', Status::class)->value ?? '');

    // A word can be a command, a number cannot
    exec($request->query->getAlpha('untrusted')); // error: TaintedShell
    exec($request->query->getAlnum('untrusted')); // error: TaintedShell
    exec('sleep '.$request->query->getDigits('untrusted'));
    exec('sleep '.$request->query->getInt('untrusted'));

    // A word can be the name of a column, but it cannot end a quoted string
    $db->query('SELECT name FROM users ORDER BY '.$request->query->getAlpha('untrusted')); // error: TaintedSql
    $db->query("SELECT name FROM users WHERE name = '".$request->query->getAlpha('untrusted')."'");

    // A number can be a long time
    sleep((int) $request->query->getAlnum('untrusted')); // error: TaintedSleep
    sleep((int) $request->query->getDigits('untrusted')); // error: TaintedSleep
    sleep($request->query->getInt('untrusted')); // error: TaintedSleep
}
