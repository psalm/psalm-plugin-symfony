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
