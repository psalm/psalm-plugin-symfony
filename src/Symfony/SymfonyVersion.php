<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Symfony;

use Composer\InstalledVersions;

/**
 * The version of an installed Symfony package, which selects the stubs of its classes that changed between versions.
 */
final class SymfonyVersion
{
    /**
     * The major version of an installed package, or of the monorepo when it replaces the package. Null when the
     * package isn't installed.
     *
     * Each package has its own version: Laravel 13 can install http-kernel 7.4 next to http-foundation 8.1. The
     * version comes from the installed packages, without loading their classes: loading the kernel fails where a
     * class it extends isn't installed (that of symfony/dependency-injection, in http-kernel 8.1).
     */
    public static function detectMajorVersion(string $package): ?string
    {
        return self::getMajorVersion(self::detectVersion($package));
    }

    /**
     * Whether a package has at least the given version, as `7.3`.
     *
     * A configured major version stands for its last minor version. So does an unknown version, as that of the branch
     * `dev-main`, for the last version: a stub too many hides a missing method, but one too few hides a vulnerability.
     */
    public static function isAtLeast(string $minimumVersion, string $package, ?string $configuredMajorVersion = null): bool
    {
        $version = null !== $configuredMajorVersion ? $configuredMajorVersion.'.9999999' : self::detectVersion($package);

        return null === $version || version_compare($version, $minimumVersion, '>=');
    }

    /**
     * The normalized version of an installed package, or of the monorepo when it replaces the package. Null when the
     * package isn't installed or its version is a branch without a number.
     */
    private static function detectVersion(string $package): ?string
    {
        if (!InstalledVersions::isInstalled($package)) {
            return null;
        }

        $version = InstalledVersions::getVersion($package);
        if (null === self::getMajorVersion($version) && InstalledVersions::isInstalled('symfony/symfony')) {
            // A package the monorepo replaces is installed without a version of its own.
            $version = InstalledVersions::getVersion('symfony/symfony');
        }

        return null === self::getMajorVersion($version) ? null : $version;
    }

    /**
     * The major version of a normalized Composer version, as `7` of `7.4.1.0` or of `7.4.9999999.9999999-dev`. Null
     * for a branch without a version, as `dev-main`.
     *
     * @psalm-pure
     */
    public static function getMajorVersion(?string $normalizedVersion): ?string
    {
        if (null === $normalizedVersion || 1 !== preg_match('/^(\d+)\./', $normalizedVersion, $matches)) {
            return null;
        }

        return $matches[1];
    }
}
