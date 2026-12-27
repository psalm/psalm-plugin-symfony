<?php // The calls of a PHP callable all give what one of them is given, unless Psalm specializes them

namespace Callables\CallsShareTaintsUnlessSpecialized;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    // Psalm specializes the calls of a pure method itself, so these are not pure
    public static int $calls = 0;

    public function getFilters(): array
    {
        return [
            new TwigFilter('count_shared', [self::class, 'countShared']),
            new TwigFilter('count_specialized', [self::class, 'countSpecialized']),
        ];
    }

    public static function countShared(string $value): string
    {
        ++self::$calls;

        return $value;
    }

    /** @psalm-taint-specialize */
    public static function countSpecialized(string $value): string
    {
        ++self::$calls;

        return $value;
    }
}

$variables = ['untrusted' => untrusted(), 'trusted' => 'trusted'];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ untrusted|count_shared }}\n{{ trusted|count_shared|raw }}", $variables);

echo twig()->render("{{ untrusted|count_specialized }}\n{{ trusted|count_specialized|raw }}", $variables);
echo twig()->render('{{ untrusted|count_specialized }}{{ trusted|count_specialized|raw }}', $variables);
