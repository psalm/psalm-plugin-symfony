<?php // A class that extends the bag of the response headers can override the method that sets a header

namespace ResponseHeaderBagIsExtended;

use Symfony\Component\HttpFoundation\ResponseHeaderBag;

use function Psalm\Testing\assertType;

// Not beside other fixtures: the headers that they set would reach this method too
final class CorsHeaderBag extends ResponseHeaderBag
{
    #[\Override]
    public function set(string $key, string|array|null $values, bool $replace = true): void
    {
        parent::set($key, $values, $replace);
        assertType('list<null|string>', $this->all($key));
    }
}
