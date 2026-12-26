<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Runs Psalter once on a copy of tests/psalter: X.php has to become X.fixed.php, or stay as it is if there is none.
 */
final class PsalterTest extends TestCase
{
    private const FILES = __DIR__.'/../psalter';

    private static string $directory;

    public static function setUpBeforeClass(): void
    {
        self::$directory = sys_get_temp_dir().'/psalm-plugin-symfony-psalter-'.bin2hex(random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->mirror(self::FILES, self::$directory);
        $filesystem->remove(glob(self::$directory.'/*.fixed.php') ?: []);
        $filesystem->dumpFile(self::$directory.'/psalm.xml', <<<'XML'
            <?xml version="1.0"?>
            <psalm errorLevel="1" findUnusedCode="false" loadLibraryPlugins="false" xmlns="https://getpsalm.org/schema/config">
                <projectFiles>
                    <directory name="."/>
                </projectFiles>
                <plugins>
                    <pluginClass class="Psalm\SymfonyPsalmPlugin\Plugin"/>
                </plugins>
            </psalm>
            XML);

        (new Process([
            \PHP_BINARY,
            'vendor/bin/psalter',
            '--config='.self::$directory.'/psalm.xml',
            '--issues=InvalidConsoleArgumentValue,InvalidConsoleOptionValue,RepositoryStringShortcut',
            '--no-progress',
            '--no-cache',
        ], \dirname(__DIR__, 2), timeout: 120))->mustRun();
    }

    public static function tearDownAfterClass(): void
    {
        (new Filesystem())->remove(self::$directory);
    }

    #[DataProvider('provideFiles')]
    public function testItFixesTheFile(string $file, string $expected): void
    {
        self::assertFileEquals($expected, self::$directory.'/'.$file);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFiles(): iterable
    {
        foreach (glob(self::FILES.'/*.php') ?: [] as $path) {
            if (!str_ends_with($path, '.fixed.php')) {
                $fixed = substr($path, 0, -4).'.fixed.php';
                yield basename($path, '.php') => [basename($path), is_file($fixed) ? $fixed : $path];
            }
        }
    }
}
