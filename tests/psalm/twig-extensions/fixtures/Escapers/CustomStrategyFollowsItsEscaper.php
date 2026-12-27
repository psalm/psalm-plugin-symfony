<?php // Escaping with a custom strategy removes what the PHP callable given to setEscaper() for it escapes

namespace Escapers\CustomStrategyFollowsItsEscaper;

use Twig\Runtime\EscaperRuntime;

final class Escaper
{
    public static function pass(string $value, string $charset): string
    {
        return $charset !== '' ? $value : '';
    }
}

$escapers = twig()->getRuntime(EscaperRuntime::class);
$untrusted = ['untrusted' => untrusted(), 'strategy' => 'safe'];

$escapers->setEscaper('safe', static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES));
echo twig()->render("{{ untrusted|e('safe')|raw }}", $untrusted);

// The callable does not escape
$escapers->setEscaper('arrow_function', static fn (string $value): string => $value);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ untrusted|e('arrow_function')|raw }}", $untrusted);

$escapers->setEscaper('array_callable', [Escaper::class, 'pass']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ untrusted|e('array_callable')|raw }}", $untrusted);

$escapers->setEscaper('string_callable', 'Escapers\CustomStrategyFollowsItsEscaper\Escaper::pass');
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ untrusted|e('string_callable')|raw }}", $untrusted);

$escapers->setEscaper('first_class_callable', Escaper::pass(...));
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ untrusted|e('first_class_callable')|raw }}", $untrusted);

// The plugin cannot find the callable
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|e(strategy)|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ untrusted|e('without_escaper')|raw }}", $untrusted);
