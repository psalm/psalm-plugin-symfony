<?php // Request has no get() method since Symfony 8, so a subclass can declare its own

// psalm-tester: requires symfony/framework-bundle >=8

namespace Symfony8\RequestHasNoGet;

use Symfony\Component\HttpFoundation\Request;

function test(Request $request): void
{
    // error: UndefinedMethod "Method Symfony\Component\HttpFoundation\Request::get does not exist"
    $request->get('q');
}

final class AuditedRequest extends Request
{
    // It would be reported if there still was a method without side effects to override
    public function get(string $key): mixed
    {
        error_log('Read '.$key);

        return $this->query->get($key);
    }
}
