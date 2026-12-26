<?php // A tainted property of an object in _context from an unkeyed context array is displayed with only the raw filter

namespace TwigExpressionObjects\TaintedPropertyObjectContextUnkeyedContext;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/**
 * @psalm-suppress InvalidReturnType
 * @return array<string, User>
 */
function contextUsers(): array {}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectContextUnkeyedContext/index.html.twig', contextUsers());
