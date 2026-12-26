<?php // PropertyPathInterface accepts int keys and string values

namespace PropertyPathInterface\PropertyPathInterfaceAcceptsIntKeysString;

use Symfony\Component\PropertyAccess\PropertyPath;

$propertyPath = new PropertyPath('foo.bar.baz');

function acceptsInt(int $int): void
{

}

function acceptsString(string $string): void
{

}

foreach ($propertyPath as $key => $path) {
    acceptsInt($key);
    acceptsString($path);
}
