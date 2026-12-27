<?php

namespace ExtensionsOfContainer\BuiltWithoutServices;

// Not in the fixture: the plugin makes Psalm scan the services of the container, and psalm-tester runs a single fixture
// only if no other is needed

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class NoConstructor extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('escape_of_simple_extension', 'htmlspecialchars')];
    }
}

final class OptionalService extends AbstractExtension
{
    private string $filter;

    public function __construct(?\Stringable $service = null)
    {
        $this->filter = 'escape_by_constructor';
    }

    public function getFilters(): array
    {
        return [new TwigFilter($this->filter, 'htmlspecialchars')];
    }
}

final class FailingConstructor extends AbstractExtension
{
    public function __construct(?\Stringable $service = null)
    {
        if (null === $service) {
            throw new \LogicException('The service is missing.');
        }
    }

    public function getFilters(): array
    {
        return [new TwigFilter('escape_without_constructor', 'htmlspecialchars')];
    }
}

final class RequiredService extends AbstractExtension
{
    public function __construct(private \Stringable $service)
    {
    }

    public function getFilters(): array
    {
        return [new TwigFilter((string) $this->service, 'htmlspecialchars')];
    }
}
