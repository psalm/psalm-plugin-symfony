<?php

use Twig\Extension\AbstractExtension;

/**
 * Has the filters, the functions and the tests of the class TwigExtension of each fixture that declares one, so
 * container.xml does not have to name them. All templates of the suite have all of them: names have to be unique.
 */
final class FixtureExtensions extends AbstractExtension
{
    /** @var list<AbstractExtension> */
    private array $extensions = [];

    public function __construct()
    {
        foreach (glob(__DIR__.'/fixtures/{*,*/*}.php', GLOB_BRACE) as $file) {
            $class = strtr(substr($file, strlen(__DIR__.'/fixtures/'), -4), '/', '\\').'\\TwigExtension';
            if (is_a($class, AbstractExtension::class, true)) {
                $this->extensions[] = new $class();
            }
        }
    }

    public function getFilters(): array
    {
        return array_merge(...array_map(static fn (AbstractExtension $extension): array => $extension->getFilters(), $this->extensions));
    }

    public function getFunctions(): array
    {
        return array_merge(...array_map(static fn (AbstractExtension $extension): array => $extension->getFunctions(), $this->extensions));
    }

    public function getTests(): array
    {
        return array_merge(...array_map(static fn (AbstractExtension $extension): array => $extension->getTests(), $this->extensions));
    }
}
