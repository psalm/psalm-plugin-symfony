<?php // A finder gives files by their path

namespace Finder;

use Symfony\Component\Finder\Finder;

use function Psalm\Testing\assertType;

function test(Finder $finder): void
{
    foreach ($finder as $path => $file) {
        assertType('non-empty-string', $path);
        assertType('\Symfony\Component\Finder\SplFileInfo', $file);
    }
}
