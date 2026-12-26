<?php // Finder is an IteratorAggregate with non-empty-string key and SplFileInfo value

namespace Finder\FinderIteratorAggregateNonEmptyStringKey;

use Symfony\Component\Finder\Finder;

use function Psalm\Testing\assertType;

function run(Finder $finder): void
{
    foreach ($finder as $key => $file) {
        echo $key;
        assertType('non-empty-string', $key);
        assertType('\Symfony\Component\Finder\SplFileInfo', $file);
    }
}
