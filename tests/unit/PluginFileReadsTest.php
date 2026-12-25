<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Tests;

use Composer\Autoload\ClassLoader;
use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\SymfonyPsalmPlugin\Plugin;

final class PluginFileReadsTest extends TestCase
{
    /**
     * @param list<string> $expectedPaths
     */
    #[DataProvider('providePluginConfigs')]
    public function testItNamesEveryPathItTries(?string $pluginConfig, array $expectedPaths, bool $analyzesTemplates = false): void
    {
        self::createPsalmConfig($analyzesTemplates ? '<extension name=".php"/><extension name=".twig"/>' : '<extension name=".php"/>');

        $config = null === $pluginConfig ? null : new \SimpleXMLElement('<pluginClass>'.$pluginConfig.'</pluginClass>');

        self::assertSame($expectedPaths, (new Plugin())->getFileReads($config)->paths);
    }

    /**
     * @return iterable<string, array{0: ?string, 1: list<string>, 2?: bool}>
     */
    public static function providePluginConfigs(): iterable
    {
        yield 'no plugin config' => [null, ['var/cache/dev/url_generating_routes.php']];

        yield 'no container' => [
            '<symfonyMajorVersion>7</symfonyMajorVersion>',
            ['var/cache/dev/url_generating_routes.php'],
        ];

        yield 'a container' => [
            '<containerXml>var/cache/test/App_KernelTestDebugContainer.xml</containerXml>',
            [
                'var/cache/test/App_KernelTestDebugContainer.xml',
                'var/cache/test/App_KernelTestDebugContainerCompiler.log',
                'var/cache/test/url_generating_routes.php',
            ],
        ];

        yield 'several containers, of one directory and of another' => [
            '<containerXml>var/cache/dev/A.xml</containerXml><containerXml>var/cache/dev/B.xml</containerXml><containerXml>/srv/cache/C.xml</containerXml>',
            [
                'var/cache/dev/A.xml',
                'var/cache/dev/ACompiler.log',
                'var/cache/dev/url_generating_routes.php',
                'var/cache/dev/B.xml',
                'var/cache/dev/BCompiler.log',
                '/srv/cache/C.xml',
                '/srv/cache/CCompiler.log',
                '/srv/cache/url_generating_routes.php',
            ],
        ];

        yield 'a container without the extension Symfony gives it has no log' => [
            '<containerXml>container.dump</containerXml>',
            ['container.dump', './url_generating_routes.php'],
        ];

        // the plugin takes the path from the project, with or without a leading slash
        foreach (['/cache/twig', 'cache/twig'] as $path) {
            yield 'the compiled templates of '.$path => [
                '<twigCachePath>'.$path.'</twigCachePath>',
                ['var/cache/dev/url_generating_routes.php', 'cache/twig/**/*.php'],
            ];
        }

        yield 'the default template root' => [
            '<symfonyMajorVersion>7</symfonyMajorVersion>',
            ['var/cache/dev/url_generating_routes.php', 'templates/**/*.twig'],
            true,
        ];

        foreach (['/app/views', 'app/views'] as $path) {
            yield 'the template root '.$path => [
                '<twigRootPath>'.$path.'</twigRootPath>',
                ['var/cache/dev/url_generating_routes.php', 'app/views/**/*.twig'],
                true,
            ];
        }

        yield 'the project as the template root' => [
            '<twigRootPath>/</twigRootPath>',
            ['var/cache/dev/url_generating_routes.php', '**/*.twig'],
            true,
        ];

        yield 'templates that are not analyzed' => [
            '<twigRootPath>app/views</twigRootPath>',
            ['var/cache/dev/url_generating_routes.php'],
        ];
    }

    /**
     * @param list<string> $packages
     */
    #[DataProvider('provideInstalledPackages')]
    #[RunInSeparateProcess]
    public function testItIsExhaustiveOnlyWithoutTheHooksReadingAnyFile(array $packages, ?string $pluginConfig, bool $exhaustive): void
    {
        self::createPsalmConfig('<extension name=".php"/>');
        self::installOnly(array_fill_keys($packages, '1.0.0.0'));

        $config = null === $pluginConfig ? null : new \SimpleXMLElement('<pluginClass>'.$pluginConfig.'</pluginClass>');

        self::assertSame($exhaustive, (new Plugin())->getFileReads($config)->exhaustive);
    }

    /**
     * @return iterable<string, array{list<string>, ?string, bool}>
     */
    public static function provideInstalledPackages(): iterable
    {
        yield 'neither Doctrine nor Twig' => [['symfony/http-foundation'], null, true];
        yield 'Doctrine: the entities are loaded' => [['doctrine/orm'], null, false];
        yield 'Twig: the templates can be anywhere' => [['twig/twig'], null, false];
        yield 'a container: the classes naming the services are loaded' => [[], '<containerXml>container.xml</containerXml>', false];
    }

    #[RunInSeparateProcess]
    public function testItDependsOnTheInstalledVersionsButNotOnThatOfTheProject(): void
    {
        self::createPsalmConfig('<extension name=".php"/>');
        self::installOnly(['symfony/http-foundation' => '7.4.0.0'], 'dev-main');
        $reads = (new Plugin())->getFileReads();

        self::installOnly(['symfony/http-foundation' => '7.4.0.0'], 'dev-feature');
        self::assertSame($reads->nonFileState, (new Plugin())->getFileReads()->nonFileState);

        self::installOnly(['symfony/http-foundation' => '8.0.0.0'], 'dev-main');
        self::assertNotSame($reads->nonFileState, (new Plugin())->getFileReads()->nonFileState);
    }

    private static function createPsalmConfig(string $fileExtensions): void
    {
        Config::loadFromXML(
            (string) getcwd(),
            '<psalm><projectFiles><directory name="src"/></projectFiles><fileExtensions>'.$fileExtensions.'</fileExtensions></psalm>',
        );
    }

    /**
     * Makes these the only installed packages, for the rest of the process.
     *
     * @param array<string, string> $versions
     */
    private static function installOnly(array $versions, string $projectVersion = 'dev-main'): void
    {
        // Composer reads the packages of every registered loader
        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            $loader->unregister();
            spl_autoload_register(static function (string $class) use ($loader, $versions): void {
                if (isset($versions['doctrine/orm']) || !str_starts_with($class, 'Doctrine\\ORM\\')) {
                    $loader->loadClass($class);
                }
            });
        }

        $packages = [];
        foreach (['app/app' => $projectVersion, ...$versions] as $name => $version) {
            $packages[$name] = [
                'pretty_version' => $version,
                'version' => $version,
                'reference' => null,
                'type' => 'library',
                'install_path' => __DIR__,
                'aliases' => [],
                'dev_requirement' => false,
            ];
        }

        InstalledVersions::reload([
            'root' => ['name' => 'app/app', 'dev' => true] + $packages['app/app'],
            'versions' => $packages,
        ]);
    }
}
