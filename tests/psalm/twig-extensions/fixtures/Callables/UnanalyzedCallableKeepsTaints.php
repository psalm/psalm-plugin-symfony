<?php // A PHP callable that Psalm does not analyze gives back all taints, except those that it says it escapes

namespace Callables\UnanalyzedCallableKeepsTaints;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('pass_in_library', [\Library::class, 'pass']),
            new TwigFilter('escape_in_library', [\Library::class, 'escape']),
            new TwigFilter('run_in_builtin', 'shell_exec'),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('pass_in_library', [\Library::class, 'pass']),
            new TwigFunction('escape_in_library', [\Library::class, 'escape']),
        ];
    }
}

$untrusted = ['untrusted' => untrusted()];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|pass_in_library|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ pass_in_library(untrusted)|raw }}', $untrusted);
echo twig()->render('{{ untrusted|escape_in_library|raw }}', $untrusted);
echo twig()->render('{{ escape_in_library(untrusted)|raw }}', $untrusted);

// Psalm knows the sinks of the builtins of PHP
// error: TaintedShell
echo twig()->render('{% do untrusted|run_in_builtin %}', $untrusted);
