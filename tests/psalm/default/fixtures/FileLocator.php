<?php // The third argument of locate() chooses between the first file and all of them

namespace FileLocator;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\FileLocatorInterface;

use function Psalm\Testing\assertType;

$locator = new FileLocator(__DIR__);

assertType('string', $locator->locate(__FILE__));
assertType('array<string>', $locator->locate(__FILE__, null, false));

function locateAll(FileLocatorInterface $locator): array
{
    return assertType('array', $locator->locate(__FILE__, null, false));
}
