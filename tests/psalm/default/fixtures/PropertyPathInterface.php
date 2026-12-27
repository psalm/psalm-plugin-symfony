<?php // A property path gives its elements by position

namespace PropertyPathInterface;

use Symfony\Component\PropertyAccess\PropertyPath;

use function Psalm\Testing\assertType;

foreach (new PropertyPath('foo.bar.baz') as $position => $element) {
    assertType('int', $position);
    assertType('string', $element);
}
