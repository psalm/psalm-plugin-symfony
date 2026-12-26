<?php // methods with a Twig attribute are marked as used

namespace TwigCallables\MethodsTwigAttributeMarkedUsed;

use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;
use Twig\Attribute\AsTwigTest;

final class AttributeExtension
{
    #[AsTwigFilter('shout')]
    public function shout(string $value): string { return $value; }

    #[AsTwigFunction('hello')]
    public function hello(): string { return 'hello'; }

    #[AsTwigTest('even')]
    public function even(int $value): bool { return 0 === $value % 2; }

    // error: PossiblyUnusedMethod "Cannot find any calls to method TwigCallables\MethodsTwigAttributeMarkedUsed\AttributeExtension::unused"
    public function unused(): void {}
}
