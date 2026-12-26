<?php // A request class declares a get() method with side effects

// psalm-tester: requires symfony/framework-bundle >=8

namespace Symfony8\RequestClassDeclaresGetMethodSideEffects;

use Symfony\Component\HttpFoundation\Request;

final class AuditedRequest extends Request
{
    public function get(string $key): mixed
    {
        error_log('Read '.$key);

        return $this->query->get($key);
    }
}
