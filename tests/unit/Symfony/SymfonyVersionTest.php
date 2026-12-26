<?php

namespace Psalm\SymfonyPsalmPlugin\Tests\Symfony;

use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Psalm\SymfonyPsalmPlugin\Symfony\SymfonyVersion;
use Symfony\Component\HttpKernel\Kernel;

#[TestDox('SymfonyVersionTest')]
class SymfonyVersionTest extends TestCase
{
    public function testDetectsTheVersionOfAPackage(): void
    {
        $this->assertSame((string) Kernel::MAJOR_VERSION, SymfonyVersion::detectMajorVersion('symfony/http-kernel'));
    }

    /**
     * Loading the kernel fails where a class it extends isn't installed (symfony/dependency-injection for http-kernel
     * 8.1): the version is read without loading it.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDetectsTheVersionWithoutLoadingTheKernel(): void
    {
        $version = SymfonyVersion::detectMajorVersion('symfony/http-kernel');

        $this->assertFalse(class_exists(Kernel::class, false));
        $this->assertSame(SymfonyVersion::getMajorVersion(InstalledVersions::getVersion('symfony/http-kernel')), $version);
    }

    public function testDetectsNoVersionOfAPackageThatIsNotInstalled(): void
    {
        $this->assertNull(SymfonyVersion::detectMajorVersion('symfony/not-installed'));
    }

    #[DataProvider('minimumVersions')]
    public function testComparesTheVersionOfAPackage(bool $expected, string $installedVersion, ?string $configuredMajorVersion = null): void
    {
        $installed = InstalledVersions::getAllRawData()[0];
        $package = ['pretty_version' => $installedVersion, 'version' => $installedVersion, 'reference' => null, 'type' => 'library', 'install_path' => __DIR__, 'aliases' => [], 'dev_requirement' => false];

        try {
            InstalledVersions::reload(['root' => $installed['root'], 'versions' => ['symfony/fake' => $package] + $installed['versions']]);
            $this->assertSame($expected, SymfonyVersion::isAtLeast('7.3', 'symfony/fake', $configuredMajorVersion));
        } finally {
            InstalledVersions::reload($installed);
        }
    }

    /**
     * @return iterable<array{0: bool, 1: string, 2?: string}>
     */
    public static function minimumVersions(): iterable
    {
        yield 'older major version' => [false, '6.4.30.0'];
        yield 'older minor version' => [false, '7.2.9.0'];
        yield 'the version itself' => [true, '7.3.0.0'];
        yield 'beta of the version' => [true, '7.3.0.0-beta1'];
        yield 'branch of the version' => [true, '7.3.9999999.9999999-dev'];
        yield 'two digits' => [true, '7.10.0.0'];
        yield 'newer major version' => [true, '8.0.0.0'];
        yield 'branch without a version' => [true, 'dev-main'];
        yield 'configured older major version' => [false, '8.0.0.0', '6'];
        yield 'configured same major version' => [true, '6.4.0.0', '7'];
    }

    #[DataProvider('normalizedVersions')]
    public function testReadsTheMajorVersion(?string $normalizedVersion, ?string $majorVersion): void
    {
        $this->assertSame($majorVersion, SymfonyVersion::getMajorVersion($normalizedVersion));
    }

    /**
     * @return iterable<array{?string, ?string}>
     */
    public static function normalizedVersions(): iterable
    {
        yield 'release' => ['7.4.1.0', '7'];
        yield 'branch' => ['8.1.9999999.9999999-dev', '8'];
        yield 'two digits' => ['10.0.0.0', '10'];
        yield 'branch without a version' => ['dev-main', null];
        yield 'unknown' => [null, null];
    }
}
