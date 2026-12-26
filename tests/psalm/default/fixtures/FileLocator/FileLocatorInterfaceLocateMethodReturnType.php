<?php // FileLocatorInterface locate method return type should be `array` when third argument is false

namespace FileLocator\FileLocatorInterfaceLocateMethodReturnType;

use function Psalm\Testing\assertType;

function test(\Symfony\Component\Config\FileLocatorInterface $locator): array
{
    return assertType('array', $locator->locate(__FILE__, null, false));
}
