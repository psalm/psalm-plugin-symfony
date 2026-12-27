<?php // The filters that a class declares by attributes are those of its AttributeExtension in the container

// psalm-tester: requires twig/twig >=3.21

namespace ExtensionsOfContainer\AttributesDeclareFilters;

use Twig\Attribute\AsTwigFilter;

final class TwigRuntime
{
    #[AsTwigFilter('trim_by_attribute')]
    public static function trim(string $value): string
    {
        return trim($value);
    }

    #[AsTwigFilter('escape_by_attribute')]
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}

$untrusted = ['untrusted' => untrusted()];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|trim_by_attribute|raw }}', $untrusted);
echo twig()->render('{{ untrusted|escape_by_attribute|raw }}', $untrusted);
