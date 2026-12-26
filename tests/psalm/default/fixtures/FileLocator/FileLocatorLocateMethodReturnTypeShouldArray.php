<?php // FileLocator locate method return type should be `array` when third argument is false

namespace FileLocator\FileLocatorLocateMethodReturnTypeShouldArray;

use function Psalm\Testing\assertType;

function test(): array
{
    $locator = new \Symfony\Component\Config\FileLocator(__DIR__);

    return assertType('array<string>', $locator->locate(__FILE__, null, false));
}
