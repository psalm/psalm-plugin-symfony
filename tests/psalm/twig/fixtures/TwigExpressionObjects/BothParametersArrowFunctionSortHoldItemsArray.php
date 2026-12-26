<?php // Both parameters of the arrow function of sort hold the items of the array

namespace TwigExpressionObjects\BothParametersArrowFunctionSortHoldItemsArray;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-api */
final class SortSink
{
    /** @psalm-taint-sink html $value */
    public function sink(string $value): int { return \strlen($value); } // error: TaintedHtml
}

echo twig()->render('TwigExpressionObjects/BothParametersArrowFunctionSortHoldItemsArray/index.html.twig', ['users' => [$user], 'sink' => new SortSink()]);
