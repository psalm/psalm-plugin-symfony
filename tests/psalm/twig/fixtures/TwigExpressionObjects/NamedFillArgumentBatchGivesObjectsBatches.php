<?php // Named fill argument of batch gives its objects to the batches

namespace TwigExpressionObjects\NamedFillArgumentBatchGivesObjectsBatches;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/NamedFillArgumentBatchGivesObjectsBatches/index.html.twig', ['user' => $user, 'items' => ['safe']]);
