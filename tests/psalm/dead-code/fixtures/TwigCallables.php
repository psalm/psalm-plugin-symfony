<?php // Twig calls the methods that filters, functions and tests are made of

namespace TwigCallables;

use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;
use Twig\Attribute\AsTwigTest;
use Twig\Environment;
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

    // error: PossiblyUnusedMethod "Cannot find any calls to method TwigCallables\AppExtension::unused"
    public function unused(): void {}
}

final class AppRuntime
{
    public function filter(string $value): string { return $value; }
    public function function(): string { return ''; }
    public function test(): bool { return true; }

    // error: PossiblyUnusedMethod "Cannot find any calls to method TwigCallables\AppRuntime::unused"
    public function unused(): void {}
}

function test(Environment $twig): void
{
    $twig->addExtension(new AppExtension());
}

// With attributes, the class needs no extension

final class AttributeExtension
{
    #[AsTwigFilter('shout')]
    public function shout(string $value): string { return $value; }

    #[AsTwigFunction('hello')]
    public function hello(): string { return 'hello'; }

    #[AsTwigTest('even')]
    public function even(int $value): bool { return 0 === $value % 2; }

    // error: PossiblyUnusedMethod "Cannot find any calls to method TwigCallables\AttributeExtension::unused"
    public function unused(): void {}
}
