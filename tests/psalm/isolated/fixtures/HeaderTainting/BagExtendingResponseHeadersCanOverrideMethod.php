<?php // A bag extending that of the response headers can override the method setting a header

namespace HeaderTainting\BagExtendingResponseHeadersCanOverrideMethod;

use Symfony\Component\HttpFoundation\ResponseHeaderBag;

use function Psalm\Testing\assertType;

final class CorsHeaderBag extends ResponseHeaderBag
{
    #[\Override]
    public function set(string $key, string|array|null $values, bool $replace = true): void
    {
        parent::set($key, $values, $replace);
        assertType('list<null|string>', $this->all($key));
    }
}
