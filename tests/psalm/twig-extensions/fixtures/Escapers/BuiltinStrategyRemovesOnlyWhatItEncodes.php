<?php // Escaping with a strategy of Twig removes the taints of HTML and quotes, but not that of a shell command

namespace Escapers\BuiltinStrategyRemovesOnlyWhatItEncodes;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('run_escaped', 'shell_exec')];
    }
}

$untrusted = ['untrusted' => untrusted()];

echo twig()->render('{{ untrusted|e|raw }}', $untrusted);
echo twig()->render('{{ untrusted|escape|raw }}', $untrusted);
echo twig()->render("{{ untrusted|e('html')|raw }}", $untrusted);
echo twig()->render("{{ untrusted|e(strategy = 'html')|raw }}", $untrusted);
echo twig()->render("{{ untrusted|e('html_attr')|raw }}", $untrusted);
echo twig()->render("{{ untrusted|e('css')|raw }}", $untrusted);
echo twig()->render("{{ untrusted|e('js')|raw }}", $untrusted);
echo twig()->render("{{ untrusted|e('url')|raw }}", $untrusted);

// No strategy escapes for a shell
// error: TaintedShell
echo twig()->render('{{ untrusted|e|run_escaped }}', $untrusted);
// error: TaintedShell
echo twig()->render("{{ untrusted|e('html')|run_escaped }}", $untrusted);
// error: TaintedShell
echo twig()->render("{{ untrusted|e('js')|run_escaped }}", $untrusted);
// error: TaintedShell
echo twig()->render("{{ untrusted|e('url')|run_escaped }}", $untrusted);
