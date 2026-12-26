<?php // Request has no get() method since Symfony 8

// psalm-tester: requires symfony/framework-bundle >=8

namespace Symfony8\RequestNoGetMethodSinceSymfony8;

use Symfony\Component\HttpFoundation\Request;

final class SearchController
{
    public function __invoke(Request $request): mixed
    {
        // error: UndefinedMethod "Method Symfony\Component\HttpFoundation\Request::get does not exist"
        return $request->get('q');
    }
}
