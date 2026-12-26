<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Twig\Environment;
use Twig\Node\DoNode;
use Twig\Node\EmbedNode;
use Twig\Node\Expression\AbstractExpression;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Expression\NameExpression;
use Twig\Node\ForNode;
use Twig\Node\IfNode;
use Twig\Node\IncludeNode;
use Twig\Node\MacroNode;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\Node\PrintNode;
use Twig\Node\SetNode;
use Twig\Node\WithNode;
use Twig\NodeTraverser;
use Twig\NodeVisitor\NodeVisitorInterface;

final class TaintAnalysisVisitor implements NodeVisitorInterface
{
    /** @var Context */
    private $context;

    /** @var PrintNodeAnalyzer */
    private $expressionAnalyzer;

    /** @var iterable<ModuleNode> the templates embedded in the template, which `embed` displays */
    private $embeddedTemplates = [];

    /** @var PrintPositionVisitor|null where in the markup the template prints each value, if found before */
    private $positions;

    /**
     * @psalm-capabilities read-props
     */
    public function __construct(Context $context, ?PrintPositionVisitor $positions = null)
    {
        $this->context = $context;
        $this->positions = $positions;
        $this->expressionAnalyzer = new PrintNodeAnalyzer($context);
    }

    #[\Override]
    public function enterNode(Node $node, Environment $env): Node
    {
        if ($node instanceof ModuleNode) {
            $this->analyzeModuleNode($node);
        }

        if ($node instanceof PrintNode) {
            $this->expressionAnalyzer->analyzePrintNode($node, $this->positions?->getPosition($node));
        }

        if ($node instanceof SetNode && !$node->getAttribute('capture')) {
            /** @var array<NameExpression> $names */
            $names = $node->getNode('names');
            // each name is given a value; Twig < 3.15 gives a single name the value itself rather than a list of it
            $values = $node->getNode('values');
            $values = $values instanceof AbstractExpression ? [$values] : iterator_to_array($values);

            foreach ($names as $i => $name) {
                if (isset($values[$i])) {
                    $this->context->taintAssignmentFromSources(
                        $name,
                        $this->expressionAnalyzer->getTaintSources($values[$i]),
                        value: $values[$i],
                        markupSources: $this->expressionAnalyzer->getMarkupSources($values[$i]),
                    );
                }
            }
        }

        if ($node instanceof IfNode) {
            // the conditions aren't output, but the calls they are made of still run, with what they are given
            foreach ($node->getNode('tests') as $i => $test) {
                if (0 === (int) $i % 2) {
                    $this->expressionAnalyzer->getTaintSources($test);
                }
            }

            $this->context->enterConditional();
        }

        if ($node instanceof DoNode) {
            // `do` doesn't output what it evaluates, but the calls it is made of still run
            $this->expressionAnalyzer->getTaintSources($node->getNode('expr'));
        }

        if ($node instanceof ForNode) {
            $this->analyzeForNode($node);
        }

        if ($node instanceof IncludeNode) {
            $this->analyzeIncludeNode($node, $env);
        }

        if ($node instanceof WithNode) {
            $this->context->enterWith(
                $node,
                $this->expressionAnalyzer->getIncludedVariables($node->hasNode('variables') ? $node->getNode('variables') : null),
                !$node->getAttribute('only'),
            );
        }

        if ($node instanceof MacroNode) {
            $this->context->enterMacro($node);
        }

        return $node;
    }

    #[\Override]
    public function leaveNode(Node $node, Environment $env): ?Node
    {
        if ($node instanceof IfNode) {
            $this->context->leaveConditional();
        }

        if ($node instanceof ForNode) {
            $this->context->leaveLoop();
        }

        if ($node instanceof WithNode) {
            $this->context->leaveWith();
        }

        if ($node instanceof MacroNode) {
            $this->context->leaveMacro($node);
        }

        return $node;
    }

    /**
     * @psalm-pure
     */
    #[\Override]
    public function getPriority()
    {
        return 0;
    }

    /**
     * A template extending another one displays what the other one outputs, given its context.
     */
    private function analyzeModuleNode(ModuleNode $node): void
    {
        /** @var iterable<ModuleNode> */
        $this->embeddedTemplates = $node->getAttribute('embedded_templates') ?? [];

        $this->context->setModule($node);

        $parent = $node->hasNode('parent') ? $node->getNode('parent') : null;
        if ($parent instanceof ConstantExpression && \is_string($parent->getAttribute('value'))) {
            $this->context->addOutput($this->context->includeTemplate(
                $node,
                $parent->getAttribute('value'),
                $this->expressionAnalyzer->getIncludedVariables(null),
                true,
            ));
        }
    }

    /**
     * The loop variables take the taints of the keys and of the values of what is looped over, in the loop only.
     */
    private function analyzeForNode(ForNode $node): void
    {
        $sequence = $node->getNode('seq');
        $sources = $this->expressionAnalyzer->getTaintSources($sequence);

        $targets = [];
        foreach (['key_target' => 'arraykey-fetch', 'value_target' => 'arrayvalue-fetch'] as $target => $pathType) {
            $variable = $node->getNode($target);
            if ($variable instanceof NameExpression) {
                $targets[] = [$variable, $pathType];
            }
        }

        $this->context->enterLoop(array_map(static fn (array $target): string => (string) $target[0]->getAttribute('name'), $targets));
        foreach ($targets as [$variable, $pathType]) {
            $this->context->taintAssignmentFromSources($variable, $sources, $pathType, true, 'arrayvalue-fetch' === $pathType ? $sequence : null, true);
        }
    }

    /**
     * `include` and `embed` display what the included template outputs, given the variables of `with` and unless
     * `only` the context of this template. The blocks an `embed` overrides are displayed with this context and
     * these variables.
     */
    private function analyzeIncludeNode(IncludeNode $node, Environment $env): void
    {
        $embeddedTemplate = null;
        if ($node instanceof EmbedNode) {
            // the template embedded, which extends the template displayed and overrides its blocks
            foreach ($this->embeddedTemplates as $template) {
                if ($template->getAttribute('index') === $node->getAttribute('index')) {
                    $embeddedTemplate = $template;
                }
            }
            $template = $embeddedTemplate?->hasNode('parent') ? $embeddedTemplate->getNode('parent') : null;
        } else {
            $template = $node->getNode('expr');
        }

        $variables = $this->expressionAnalyzer->getIncludedVariables($node->hasNode('variables') ? $node->getNode('variables') : null);
        if ($template instanceof ConstantExpression && \is_string($template->getAttribute('value'))) {
            $this->context->addOutput($this->context->includeTemplate(
                $node,
                $template->getAttribute('value'),
                $variables,
                !$node->getAttribute('only'),
            ));
        }

        if (null !== $embeddedTemplate) {
            $this->context->enterWith($node, $variables, !$node->getAttribute('only'));
            (new NodeTraverser($env, [$this]))->traverse($embeddedTemplate->getNode('blocks'));
            $this->context->leaveWith();
        }
    }
}
