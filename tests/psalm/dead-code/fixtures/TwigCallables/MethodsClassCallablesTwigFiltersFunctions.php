<?php // methods of class callables of Twig filters, functions and tests are marked as used

namespace TwigCallables\MethodsClassCallablesTwigFiltersFunctions;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

final class AppExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('static', [self::class, 'staticFilter']),
            new TwigFilter('runtime', [AppRuntime::class, 'filter']),
        ];
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('runtime', callable: [AppRuntime::class, 'function'])];
    }

    #[\Override]
    public function getTests(): array
    {
        return [new TwigTest('runtime', [AppRuntime::class, 'test'])];
    }

    public static function staticFilter(string $value): string { return $value; }
    // error: PossiblyUnusedMethod "Cannot find any calls to method TwigCallables\MethodsClassCallablesTwigFiltersFunctions\AppExtension::unused"
    public function unused(): void {}
}

final class AppRuntime
{
    public function filter(string $value): string { return $value; }
    public function function(): string { return ''; }
    public function test(): bool { return true; }
    // error: PossiblyUnusedMethod "Cannot find any calls to method TwigCallables\MethodsClassCallablesTwigFiltersFunctions\AppRuntime::unused"
    public function unused(): void {}
}

function test(\Twig\Environment $twig): void
{
    $twig->addExtension(new AppExtension());
}
