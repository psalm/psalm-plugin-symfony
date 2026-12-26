<?php // All parameters of a bag are keyed by string | attributes

// psalm-tester: requires symfony/http-foundation >=7

namespace RequestBagKeys\AllParametersBagKeyedString\Attributes;

use Symfony\Component\HttpFoundation\Request;

final class App
{
    public function __invoke(Request $request): void
    {
        foreach ($request->attributes->all() as $key => $_value) {
            $this->takesString($key);
        }
    }

    private function takesString(string $key): void
    {
    }
}
