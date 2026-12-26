<?php // FileLocator locate method return type should be `string` when third argument is true

namespace FileLocator\FileLocatorLocateMethodReturnTypeShouldString;

use function Psalm\Testing\assertType;

function test(): string
{
    $locator = new \Symfony\Component\Config\FileLocator(__DIR__);

    return assertType('string', $locator->locate(__FILE__));
}
