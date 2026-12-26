<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Tests\Psalm;

use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Plugin\EventHandler\BeforeExpressionAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\BeforeExpressionAnalysisEvent;
use Psalm\SymfonyPsalmPlugin\Twig\TemplateFileAnalyzer;
use Twig\Loader\LoaderInterface;
use Twig\Source;

/**
 * Lets a fixture write a Twig template where it renders it: twig()->render('{{ name|raw }}', ['name' => $name]).
 * The templates that it includes, extends or imports go into a third argument, by the names it uses for them:
 * twig()->render('{% include "part" %}', ['name' => $name], ['part' => '{{ name|raw }}']).
 * The first argument can also be one of these names, for templates that include each other.
 *
 * Each template is analyzed as a file would be, under a name of its own, so equal templates of two calls do not share
 * their taints. The call then gets that name instead, which is all the plugin sees.
 *
 * @psalm-api
 */
final class InlineTemplates implements BeforeExpressionAnalysisInterface, LoaderInterface
{
    /** The methods and the functions that render a template, with the position of the argument for other templates */
    private const OTHER_TEMPLATES = ['render' => 2, 'render_view' => 3];

    /** @var array<string, Source> */
    private static array $templates = [];

    public function __construct(private readonly LoaderInterface $files)
    {
    }

    #[\Override]
    public static function beforeExpressionAnalysis(BeforeExpressionAnalysisEvent $event): ?bool
    {
        $call = $event->getExpr();
        $source = $event->getStatementsSource();
        if ((!$call instanceof MethodCall && !$call instanceof StaticCall && !$call instanceof FuncCall)
            || !$call->name instanceof Identifier && !$call->name instanceof Name
            || !isset(self::OTHER_TEMPLATES[$call->name->toString()])
            || !$source instanceof StatementsAnalyzer
        ) {
            return null;
        }
        $positionOfOthers = self::OTHER_TEMPLATES[$call->name->toString()];

        $template = ($call->getArgs()[0] ?? null)?->value;
        $others = ($call->getArgs()[$positionOfOthers] ?? null)?->value;
        if (!$template instanceof String_ || (!$others instanceof Array_ && 1 !== preg_match('/\{[{%]/', $template->value))) {
            return null;
        }

        $twig = TemplateFileAnalyzer::getEnvironment($event->getCodebase());
        if (!$twig->getLoader() instanceof self) {
            $twig->setLoader(new self($twig->getLoader()));
        }

        $prefix = $source->getFileName().':'.$call->getStartFilePos();
        $templates = [$prefix => $template];
        $names = [];
        foreach ($others instanceof Array_ ? $others->items : [] as $item) {
            if (!$item->key instanceof String_ || !$item->value instanceof String_) {
                throw new \LogicException('Write the names and the code of the other templates as strings: '.$source->getFileName());
            }
            $name = $prefix.'/'.$item->key->value;
            $templates[$name] = $item->value;
            $names[$item->key->value] = $name;
        }

        foreach ($templates as $name => $string) {
            // the line breaks give an error in the template the line of the fixture that it is on
            $isHeredoc = \in_array($string->getAttribute('kind'), [String_::KIND_HEREDOC, String_::KIND_NOWDOC], true);
            $code = str_repeat("\n", $string->getStartLine() - ($isHeredoc ? 0 : 1)).(string) preg_replace_callback(
                '/(?<=\binclude|\binclude\(|\bembed|\bextends|\bimport|\bfrom)(\s*[\'"])([^\'"]+)(?=[\'"])/',
                static fn (array $match): string => $match[1].($names[$match[2]] ?? $match[2]),
                $string->value,
            );
            self::$templates[$name] = new Source($code, $name, $source->getFilePath());
        }
        foreach (array_keys($templates) as $name) {
            (new TemplateFileAnalyzer($source->getProjectAnalyzer(), $source->getFilePath(), $name))->analyze();
        }
        $call->args = \array_slice($call->args, 0, $positionOfOthers);
        $template->value = $names[$template->value] ?? $prefix;

        return null;
    }

    #[\Override]
    public function getSourceContext(string $name): Source
    {
        return self::$templates[$name] ?? $this->files->getSourceContext($name);
    }

    #[\Override]
    public function getCacheKey(string $name): string
    {
        return isset(self::$templates[$name]) ? $name : $this->files->getCacheKey($name);
    }

    #[\Override]
    public function isFresh(string $name, int $time): bool
    {
        return isset(self::$templates[$name]) || $this->files->isFresh($name, $time);
    }

    #[\Override]
    public function exists(string $name): bool
    {
        return isset(self::$templates[$name]) || $this->files->exists($name);
    }
}
