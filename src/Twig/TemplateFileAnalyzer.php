<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Context as PsalmContext;
use Psalm\Internal\Analyzer\FileAnalyzer;
use Psalm\IssueBuffer;
use Psalm\SymfonyPsalmPlugin\Issue\UnanalyzedTwigTemplate;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\ExtensionInterface;
use Twig\Loader\ArrayLoader;
use Twig\Loader\FilesystemLoader;
use Twig\Node\Node;
use Twig\NodeTraverser;
use Twig\Source;

/**
 * This class is to be used as a "checker" for the `.twig` files in the psalm configuration.
 */
final class TemplateFileAnalyzer extends FileAnalyzer
{
    public const DEFAULT_ROOT_PATH = 'templates';

    private static string $rootPath = self::DEFAULT_ROOT_PATH;

    /**
     * @var list<array{class-string, ?class-string}>
     */
    private static array $extensionClasses = [];

    private static ?Environment $environment = null;

    /**
     * @param list<array{class-string, ?class-string}> $extensionClasses the class of each extension, and the runtime
     *                                                                   class an AttributeExtension is built from
     */
    public static function initExtensions(array $extensionClasses): void
    {
        self::$extensionClasses = $extensionClasses;
        self::$environment = null;
    }

    #[\Override]
    public function analyze(
        ?PsalmContext $file_context = null,
        ?PsalmContext $global_context = null,
    ): void {
        $codebase = $this->project_analyzer->getCodebase();
        $taint = $codebase->taint_flow_graph;

        if (null === $taint) {
            return;
        }

        $twig = self::getEnvironment($codebase);

        $local_file_name = self::getTemplateName($this->file_name);
        try {
            $twig_source = $twig->getLoader()->getSourceContext($local_file_name);
            $tree = $twig->parse($twig->tokenize($twig_source));
        } catch (Error $error) {
            // e.g. a filter of an extension the analysis was not given
            $line = max(1, $error->getTemplateLine());
            $lines = explode("\n", $codebase->getFileContents($this->file_path));
            $start = \strlen(implode("\n", \array_slice($lines, 0, $line - 1))) + (1 < $line ? 1 : 0);
            IssueBuffer::maybeAdd(new UnanalyzedTwigTemplate(
                $error->getRawMessage(),
                new CodeLocation\Raw(implode("\n", $lines), $this->file_path, $this->file_name, $start, $start + \strlen($lines[$line - 1] ?? '')),
            ));

            return;
        }

        $twigContext = new Context($twig_source, $taint, $twig, $codebase, $this, $file_context ?? new PsalmContext());

        // where in the markup the template, and the templates it embeds, print each value
        $positions = new PrintPositionVisitor();
        $positionTraverser = new NodeTraverser($twig, [$positions]);
        $positionTraverser->traverse($tree);
        /** @var iterable<Node> $embeddedTemplates */
        $embeddedTemplates = $tree->getAttribute('embedded_templates') ?? [];
        foreach ($embeddedTemplates as $embeddedTemplate) {
            $positionTraverser->traverse($embeddedTemplate);
        }

        $traverser = new NodeTraverser($twig, [
            new TaintAnalysisVisitor($twigContext, $positions),
        ]);

        $traverser->traverse($tree);

        // the objects its functions give don't depend on what it is rendered with
        TemplateEvaluator::evaluate($codebase, $taint, $twig, $local_file_name, []);
        $twigContext->taintUnassignedVariables($local_file_name);
        $twigContext->taintSinks($local_file_name);
    }

    /**
     * The Twig environment the templates are analyzed with.
     */
    public static function getEnvironment(Codebase $codebase): Environment
    {
        if (null !== self::$environment) {
            return self::$environment;
        }

        // a template outside of the root is named after its path in the project
        $paths = is_dir($codebase->config->base_dir.DIRECTORY_SEPARATOR.self::$rootPath) ? [self::$rootPath, '.'] : ['.'];
        $loader = new FilesystemLoader($paths, $codebase->config->base_dir);
        $twig = new Environment($loader, [
            'cache' => false,
            'auto_reload' => true,
            'debug' => true,
            'optimizations' => 0,
            'strict_variables' => false,
        ]);
        foreach (self::$extensionClasses as [$extensionClass, $runtimeClass]) {
            if (!class_exists($extensionClass) || !is_a($extensionClass, ExtensionInterface::class, true)) {
                continue;
            }

            $reflection = new \ReflectionClass($extensionClass);
            $constructor = $reflection->getConstructor();
            $builds = [];
            if (\is_string($runtimeClass)) {
                $builds[] = static fn (): ExtensionInterface => new $extensionClass($runtimeClass);
            } else {
                // the services of an extension are not available, but a constructor that can do without them (like those
                // of the Symfony bridge extensions) still initializes its properties; one that fails without them may
                // still give an extension that works without its constructor
                if (null === $constructor || ($constructor->isPublic() && 0 === $constructor->getNumberOfRequiredParameters())) {
                    $builds[] = static fn (): ExtensionInterface => new $extensionClass();
                }
                $builds[] = static fn (): ExtensionInterface => $reflection->newInstanceWithoutConstructor();
            }

            $extension = null;
            $failure = '';
            foreach ($builds as $build) {
                // Twig initializes an extension lazily, an extension built without its constructor may then fail for every template
                try {
                    $candidate = $build();
                    $probe = new Environment(new ArrayLoader());
                    $probe->addExtension($candidate);
                    $probe->parse($probe->tokenize(new Source('', 'probe')));
                    $extension = $candidate;
                    break;
                } catch (\Throwable $error) {
                    $failure = $error->getMessage();
                }
            }

            if (null === $extension) {
                $codebase->progress->warning(\sprintf('The Twig extension %s is not used to analyze the templates: %s', $extensionClass, $failure));

                continue;
            }

            $twig->addExtension($extension);
        }

        return self::$environment = $twig;
    }

    /**
     * The name of the template of the file $file_name (its path in the project): its path from the template root, or
     * its path in the project if it is outside of the root.
     */
    public static function getTemplateName(string $file_name): string
    {
        return str_starts_with($file_name, self::$rootPath.'/')
            ? substr($file_name, \strlen(self::$rootPath) + 1)
            : $file_name;
    }

    public static function setTemplateRootPath(string $rootPath): void
    {
        self::$rootPath = $rootPath;
        self::$environment = null;
    }
}
