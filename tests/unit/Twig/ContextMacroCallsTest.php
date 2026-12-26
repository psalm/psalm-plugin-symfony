<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Tests\Twig;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\SymfonyPsalmPlugin\Twig\Context;
use Psalm\SymfonyPsalmPlugin\Twig\TaintAnalysisVisitor;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\NodeTraverser;

/**
 * The taint graph grows linearly with the calls of one macro with different attributes of one object
 * (https://github.com/psalm/psalm-plugin-symfony/issues/426).
 */
class ContextMacroCallsTest extends TestCase
{
    #[DataProvider('provideMacros')]
    public function testGraphGrowsLinearlyWithTheCallsOfAMacro(string $macros, string $otherTemplate): void
    {
        $edges = array_map(static fn (int $calls): int => self::countEdges($macros, $otherTemplate, $calls), [2, 6, 10]);

        self::assertGreaterThan($edges[0], $edges[1]);
        self::assertSame($edges[1] - $edges[0], $edges[2] - $edges[1]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideMacros(): iterable
    {
        yield 'a macro reading no attribute' => [
            '{% macro field(label, value) %}{{ label }}: {{ value|raw }}{% endmacro %}',
            '',
        ];
        yield 'macros of two templates calling each other' => [
            '{% import "%other%" as other %}'
                .'{% macro field(label, value) %}{{ label }}: {{ other.show(value) }}{% endmacro %}'
                .'{% macro leaf(value) %}{{ value|raw }}{% endmacro %}',
            '{% import "%main%" as main %}{% macro show(value) %}{{ main.leaf(value) }}{% endmacro %}',
        ];
    }

    /**
     * How many edges the graph has once a template calling the macro `field` $calls times is analyzed.
     */
    private static function countEdges(string $macros, string $otherTemplate, int $calls): int
    {
        $code = $macros.'{% import _self as f %}';
        for ($i = 1; $i <= $calls; ++$i) {
            $code .= "\n{{ f.field('l$i', x.a$i) }}";
        }

        // what a template reads is kept by its name for the whole process
        $id = md5($code);
        $names = ['%main%' => "main-$id.twig", '%other%' => "other-$id.twig"];
        $twig = new Environment(new ArrayLoader([
            $names['%main%'] => strtr($code, $names),
            $names['%other%'] => strtr($otherTemplate, $names),
        ]), ['optimizations' => 0]);
        $source = $twig->getLoader()->getSourceContext($names['%main%']);
        $graph = new TaintFlowGraph();
        (new NodeTraverser($twig, [new TaintAnalysisVisitor(new Context($source, $graph, $twig))]))
            ->traverse($twig->parse($twig->tokenize($source)));

        return array_sum(array_map(static fn (array $edges): int => \count($edges) - 1, $graph->summarizeEdges()));
    }
}
