<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Tests\Twig;

use PHPUnit\Framework\TestCase;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\SymfonyPsalmPlugin\Twig\Context;
use Psalm\SymfonyPsalmPlugin\Twig\TaintAnalysisVisitor;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\NodeTraverser;

/**
 * A call of a macro only links its own arguments, so that the graph grows linearly with the calls of one macro with
 * different attributes of one object (https://github.com/psalm/psalm-plugin-symfony/issues/426).
 */
class ContextMacroCallsTest extends TestCase
{
    public function testEachCallOfAMacroAddsTheSameNumberOfEdges(): void
    {
        $edges = array_map(self::countEdges(...), [10, 20, 30]);

        self::assertGreaterThan($edges[0], $edges[1]);
        self::assertSame($edges[1] - $edges[0], $edges[2] - $edges[1]);
    }

    /**
     * How many edges the graph has once a template calling a macro $calls times is analyzed.
     */
    private static function countEdges(int $calls): int
    {
        $code = '{% macro field(label, value) %}{{ label }}: {{ value|raw }}{% endmacro %}{% import _self as f %}';
        for ($i = 1; $i <= $calls; ++$i) {
            $code .= "\n{{ f.field('l$i', x.a$i) }}";
        }

        // what a template reads is kept by its name
        $name = "calls$calls.twig";
        $twig = new Environment(new ArrayLoader([$name => $code]), ['optimizations' => 0]);
        $source = $twig->getLoader()->getSourceContext($name);
        $graph = new TaintFlowGraph();
        (new NodeTraverser($twig, [new TaintAnalysisVisitor(new Context($source, $graph, $twig))]))
            ->traverse($twig->parse($twig->tokenize($source)));

        return array_sum(array_map(static fn (array $edges): int => \count($edges) - 1, $graph->summarizeEdges()));
    }
}
