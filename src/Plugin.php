<?php

namespace Psalm\SymfonyPsalmPlugin;

use Composer\InstalledVersions;
use Doctrine\Common\Annotations\AnnotationRegistry;
use Psalm\Config;
use Psalm\Exception\ConfigException;
use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\PluginFileReads;
use Psalm\Plugin\PluginFileReadsInterface;
use Psalm\Plugin\PluginFixableIssuesInterface;
use Psalm\Plugin\RegistrationInterface;
use Psalm\SymfonyPsalmPlugin\Handler\AiTemplateVariablesHandler;
use Psalm\SymfonyPsalmPlugin\Handler\AnnotationHandler;
use Psalm\SymfonyPsalmPlugin\Handler\AutowireCallableHandler;
use Psalm\SymfonyPsalmPlugin\Handler\ConsoleHandler;
use Psalm\SymfonyPsalmPlugin\Handler\ContainerDependencyHandler;
use Psalm\SymfonyPsalmPlugin\Handler\ContainerHandler;
use Psalm\SymfonyPsalmPlugin\Handler\ControllerArgumentHandler;
use Psalm\SymfonyPsalmPlugin\Handler\DoctrineQueryBuilderHandler;
use Psalm\SymfonyPsalmPlugin\Handler\DoctrineRepositoryHandler;
use Psalm\SymfonyPsalmPlugin\Handler\FrameworkCallsHandler;
use Psalm\SymfonyPsalmPlugin\Handler\HeaderBagHandler;
use Psalm\SymfonyPsalmPlugin\Handler\InsecureCookieHandler;
use Psalm\SymfonyPsalmPlugin\Handler\LiveComponentHandler;
use Psalm\SymfonyPsalmPlugin\Handler\ParameterBagHandler;
use Psalm\SymfonyPsalmPlugin\Handler\RequiredPropertyHandler;
use Psalm\SymfonyPsalmPlugin\Handler\RequiredSetterHandler;
use Psalm\SymfonyPsalmPlugin\Handler\RouterHandler;
use Psalm\SymfonyPsalmPlugin\Handler\ServiceLocatorHandler;
use Psalm\SymfonyPsalmPlugin\Handler\ValidatorRegexTaintHandler;
use Psalm\SymfonyPsalmPlugin\Issue\InvalidConsoleArgumentValue;
use Psalm\SymfonyPsalmPlugin\Issue\InvalidConsoleOptionValue;
use Psalm\SymfonyPsalmPlugin\Issue\RepositoryStringShortcut;
use Psalm\SymfonyPsalmPlugin\Provider\FormGetErrorsReturnTypeProvider;
use Psalm\SymfonyPsalmPlugin\Symfony\ContainerMeta;
use Psalm\SymfonyPsalmPlugin\Symfony\StubbedClass;
use Psalm\SymfonyPsalmPlugin\Symfony\SymfonyVersion;
use Psalm\SymfonyPsalmPlugin\Twig\AnalyzedTemplatesTainter;
use Psalm\SymfonyPsalmPlugin\Twig\CachedTemplatesMapping;
use Psalm\SymfonyPsalmPlugin\Twig\CachedTemplatesTainter;
use Psalm\SymfonyPsalmPlugin\Twig\TemplateFileAnalyzer;
use Psalm\SymfonyPsalmPlugin\Twig\TwigUtils;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

/**
 * @psalm-suppress UnusedClass
 */
final class Plugin implements PluginEntryPointInterface, PluginFileReadsInterface, PluginFixableIssuesInterface
{
    /**
     * The directories of the version-specific stubs, by the package whose version selects them.
     */
    private const VERSIONED_STUB_PACKAGES = [
        'Bundle/FrameworkBundle' => 'symfony/framework-bundle',
        'Component/HttpFoundation' => 'symfony/http-foundation',
        'Component/Serializer' => 'symfony/serializer',
        'Component/Validator' => 'symfony/validator',
    ];

    /**
     * The directories of the stubs of methods a minor version added, by the package that has them since the version
     * the directory starts with. On an older version, such a stub would hide that the method doesn't exist.
     */
    private const MINIMUM_VERSION_STUB_PACKAGES = [
        '7.1/Component/HttpFoundation' => 'symfony/http-foundation',
        '7.3/Component/Process' => 'symfony/process',
    ];

    /**
     * Every path the plugin tries, not only those it finds.
     *
     * `atLeast()` if a hook also loads classes of the project, which can be any (the entities given to
     * getRepository(), the classes whose constants name the services), or reads templates, which can be outside of the
     * template root.
     */
    #[\Override]
    public function getFileReads(?\SimpleXMLElement $config = null): PluginFileReads
    {
        $paths = [];
        foreach ($config->containerXml ?? [] as $containerXml) {
            $containerXmlPath = (string) $containerXml;
            $paths[] = $containerXmlPath;
            $compilerLogPath = ContainerMeta::getCompilerLogPath($containerXmlPath);
            if (null !== $compilerLogPath) {
                $paths[] = $compilerLogPath;
            }
            $paths[] = RouterHandler::getRoutesCacheFile($containerXmlPath);
        }

        $exhaustive = [] === $paths
            && !class_exists(\Doctrine\ORM\QueryBuilder::class)
            && !InstalledVersions::isInstalled('twig/twig');

        if ([] === $paths) {
            $paths[] = RouterHandler::getRoutesCacheFile(null);
        }

        if (isset($config->twigCachePath)) {
            $paths[] = ltrim((string) $config->twigCachePath.'/**/*.php', '/');
        }

        // Without this extension no template is analyzed, so none has a sink: naming them would only make each edit of
        // a template drop the caches
        if (in_array('twig', Config::getInstance()->getFileExtensions(), true)) {
            $paths[] = ltrim((string) ($config->twigRootPath ?? TemplateFileAnalyzer::DEFAULT_ROOT_PATH).'/**/*.twig', '/');
        }

        $paths = array_values(array_unique($paths));

        return $exhaustive
            ? PluginFileReads::only($paths, self::getInstalledVersions())
            : PluginFileReads::atLeast($paths, self::getInstalledVersions());
    }

    /**
     * The versions of the installed packages, which select the stubs and the hooks.
     *
     * Not the file they come from, `vendor/composer/installed.php`: it also holds the commit of the project, so every
     * commit would drop the caches of a CI job.
     */
    private static function getInstalledVersions(): string
    {
        $versions = [];
        foreach (InstalledVersions::getAllRawData() as $installed) {
            // the version of the project is its branch
            unset($installed['versions'][$installed['root']['name']]);
            $versions[] = array_map(static fn (array $package): ?string => $package['version'] ?? null, $installed['versions']);
        }

        return json_encode($versions, \JSON_THROW_ON_ERROR);
    }

    #[\Override]
    public function getFixableIssues(?\SimpleXMLElement $config = null): array
    {
        return [
            InvalidConsoleArgumentValue::class,
            InvalidConsoleOptionValue::class,
            RepositoryStringShortcut::class,
        ];
    }

    #[\Override]
    public function __invoke(RegistrationInterface $registration, ?\SimpleXMLElement $config = null): void
    {
        require_once __DIR__.'/Handler/HeaderBagHandler.php';
        require_once __DIR__.'/Handler/InsecureCookieHandler.php';
        require_once __DIR__.'/Handler/ContainerHandler.php';
        require_once __DIR__.'/Handler/ConsoleHandler.php';
        require_once __DIR__.'/Handler/ContainerDependencyHandler.php';
        require_once __DIR__.'/Handler/RequiredPropertyHandler.php';
        require_once __DIR__.'/Handler/RequiredSetterHandler.php';
        require_once __DIR__.'/Handler/RouterHandler.php';
        require_once __DIR__.'/Handler/FrameworkCallsHandler.php';
        require_once __DIR__.'/Handler/ServiceLocatorHandler.php';
        require_once __DIR__.'/Handler/AutowireCallableHandler.php';
        require_once __DIR__.'/Handler/ValidatorRegexTaintHandler.php';
        require_once __DIR__.'/Handler/LiveComponentHandler.php';
        require_once __DIR__.'/Handler/ControllerArgumentHandler.php';
        require_once __DIR__.'/Handler/AiTemplateVariablesHandler.php';
        require_once __DIR__.'/Provider/FormGetErrorsReturnTypeProvider.php';

        $registration->registerHooksFromClass(HeaderBagHandler::class);
        $registration->registerHooksFromClass(InsecureCookieHandler::class);
        $registration->registerHooksFromClass(ConsoleHandler::class);
        $registration->registerHooksFromClass(ContainerDependencyHandler::class);
        $registration->registerHooksFromClass(RequiredPropertyHandler::class);
        $registration->registerHooksFromClass(RequiredSetterHandler::class);
        $registration->registerHooksFromClass(RouterHandler::class);
        $registration->registerHooksFromClass(FrameworkCallsHandler::class);
        $registration->registerHooksFromClass(ServiceLocatorHandler::class);
        ServiceLocatorHandler::init(null);
        $registration->registerHooksFromClass(AutowireCallableHandler::class);
        AutowireCallableHandler::init(null);
        // Without its package, the handler finds no call to look at, yet it would still run after every expression
        if (InstalledVersions::isInstalled('symfony/validator')) {
            $registration->registerHooksFromClass(ValidatorRegexTaintHandler::class);
        }
        $registration->registerHooksFromClass(LiveComponentHandler::class);
        $registration->registerHooksFromClass(ControllerArgumentHandler::class);
        ControllerArgumentHandler::init(null);
        $registration->registerHooksFromClass(AiTemplateVariablesHandler::class);

        if (class_exists(\Doctrine\ORM\QueryBuilder::class)) {
            require_once __DIR__.'/Handler/DoctrineQueryBuilderHandler.php';
            $registration->registerHooksFromClass(DoctrineQueryBuilderHandler::class);

            require_once __DIR__.'/Handler/DoctrineRepositoryHandler.php';
            $registration->registerHooksFromClass(DoctrineRepositoryHandler::class);
        }

        if (class_exists(AnnotationRegistry::class)) {
            if (method_exists(AnnotationRegistry::class, 'registerLoader')) {
                AnnotationRegistry::registerLoader('class_exists');
            }

            require_once __DIR__.'/Handler/AnnotationHandler.php';
            $registration->registerHooksFromClass(AnnotationHandler::class);
        }

        if (isset($config->containerXml)) {
            $containerMeta = new ContainerMeta((array) $config->containerXml);
            ContainerHandler::init($containerMeta);
            RouterHandler::init($containerMeta);
            ServiceLocatorHandler::init($containerMeta);
            AutowireCallableHandler::init($containerMeta);
            ControllerArgumentHandler::init($containerMeta);

            try {
                /** @psalm-var list<array{class-string, ?class-string}> $extensionClasses */
                $extensionClasses = array_filter(array_map(function (array $m) use ($containerMeta) {
                    if ('addExtension' !== $m[0]) {
                        return null;
                    }

                    try {
                        $definition = $containerMeta->get($m[1][0]);
                        $class = $definition->getClass();
                    } catch (ServiceNotFoundException $e) {
                        return null;
                    }

                    // Twig >= 3.21: the extension is built from the runtime class given as its argument
                    return null === $class ? null : [$class, \Twig\Extension\AttributeExtension::class === $class ? ($definition->getArguments()[0] ?? null) : null];
                }, $containerMeta->get('twig')->getMethodCalls()));
                TemplateFileAnalyzer::initExtensions($extensionClasses);
            } catch (ServiceNotFoundException $e) {
            }

            require_once __DIR__.'/Handler/ParameterBagHandler.php';
            ParameterBagHandler::init($containerMeta);
            $registration->registerHooksFromClass(ParameterBagHandler::class);
        }

        $registration->registerHooksFromClass(ContainerHandler::class);

        $configuredMajorVersion = isset($config->symfonyMajorVersion) ? (string) $config->symfonyMajorVersion : null;

        $this->addStubs($registration, __DIR__.'/Stubs/common');
        foreach (self::VERSIONED_STUB_PACKAGES as $directory => $package) {
            $majorVersion = $configuredMajorVersion ?? SymfonyVersion::detectMajorVersion($package);
            if (null !== $majorVersion) {
                $this->addStubs($registration, __DIR__.'/Stubs/'.$majorVersion.'/'.$directory);
            }
        }
        foreach (self::MINIMUM_VERSION_STUB_PACKAGES as $directory => $package) {
            if (SymfonyVersion::isAtLeast(explode('/', $directory)[0], $package, $configuredMajorVersion)) {
                $this->addStubs($registration, __DIR__.'/Stubs/'.$directory);
            }
        }
        // Since 7.4, prototype() declares the parent node that end() returns. The stub would hide it.
        if (!SymfonyVersion::isAtLeast('7.4', 'symfony/config', $configuredMajorVersion)) {
            $this->addStubs($registration, __DIR__.'/Stubs/before-7.4/Component/Config');
        }
        $this->addStubs($registration, __DIR__.'/Stubs/php');

        if (isset($config->twigCachePath)) {
            $twig_cache_path = getcwd().DIRECTORY_SEPARATOR.ltrim((string) $config->twigCachePath, DIRECTORY_SEPARATOR);
            if (!is_dir($twig_cache_path) || !is_readable($twig_cache_path)) {
                throw new ConfigException(sprintf('The twig cache directory %s is missing or not readable.', $twig_cache_path));
            }

            require_once __DIR__.'/Twig/CachedTemplatesTainter.php';
            $registration->registerHooksFromClass(CachedTemplatesTainter::class);

            require_once __DIR__.'/Twig/CachedTemplatesMapping.php';
            $registration->registerHooksFromClass(CachedTemplatesMapping::class);
            CachedTemplatesMapping::setCachePath($twig_cache_path);
        }

        require_once __DIR__.'/Twig/AnalyzedTemplatesTainter.php';
        foreach ($config->twigRenderMethod ?? [] as $renderMethod) {
            $method = explode('::', trim((string) $renderMethod));
            $templateArgument = (int) ($renderMethod['templateArgument'] ?? 0);
            $contextArgument = (int) ($renderMethod['contextArgument'] ?? 1);
            $templateDirectoryArgument = isset($renderMethod['templateDirectoryArgument']) ? (int) $renderMethod['templateDirectoryArgument'] : null;
            if (2 !== count($method) || '' === $method[0] || '' === $method[1] || $templateArgument < 0 || $contextArgument < 0 || (null !== $templateDirectoryArgument && $templateDirectoryArgument < 0)) {
                throw new ConfigException(sprintf('The twig render method %s is not of the form Class::method with arguments counted from 0.', (string) $renderMethod));
            }

            AnalyzedTemplatesTainter::addRenderMethod($method[0], $method[1], $templateArgument, $contextArgument, $templateDirectoryArgument);
        }
        // Without Twig, no template is rendered, yet the handler would still run after every expression and method call
        if (InstalledVersions::isInstalled('twig/twig')) {
            $registration->registerHooksFromClass(AnalyzedTemplatesTainter::class);
        }
        foreach ($config->twigConstant ?? [] as $constant) {
            $name = trim((string) ($constant['name'] ?? ''));
            if ('' === $name) {
                throw new ConfigException('A twig constant has no name.');
            }

            TwigUtils::addConstant($name, (string) $constant);
        }

        if (isset($config->twigRootPath)) {
            $twig_root_path = trim((string) $config->twigRootPath, DIRECTORY_SEPARATOR);
            $real_path = getcwd().DIRECTORY_SEPARATOR.$twig_root_path;
            if (!is_dir($real_path) || !is_readable($real_path)) {
                throw new ConfigException(sprintf('The twig templates root directory %s is missing or not readable.', $twig_root_path));
            }

            TemplateFileAnalyzer::setTemplateRootPath($twig_root_path);
        }

        $registration->registerHooksFromClass(FormGetErrorsReturnTypeProvider::class);
    }

    private function addStubs(RegistrationInterface $registration, string $path): void
    {
        if (!is_dir($path)) {
            // e.g., looking for stubs for version 3, but there aren't any at time of writing, so don't try and load them.
            return;
        }

        $a = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path));
        foreach ($a as $file) {
            if (!$file->isDir() && StubbedClass::isLoadable($file->getPathname())) {
                $registration->addStubFile($file->getPathname());
            }
        }
    }
}
