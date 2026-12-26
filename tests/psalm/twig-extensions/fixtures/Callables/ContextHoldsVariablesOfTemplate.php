<?php // The context that a PHP callable asks for holds the variables of the template, with those of the templates that include it

namespace Callables\ContextHoldsVariablesOfTemplate;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('from_context', [self::class, 'fromContext'], ['needs_context' => true])];
    }

    /** @param array<string, mixed> $context */
    public static function fromContext(array $context, string $name): mixed
    {
        return $context[$name] ?? '';
    }
}

$untrusted = ['untrusted' => untrusted()];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{{ 'untrusted'|from_context|raw }}", $untrusted);

// Of the including template
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" %}', $untrusted, ['part' => "{% block content %}{{ 'untrusted'|from_context|raw }}{% endblock %}"]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ include("part") }}', $untrusted, ['part' => "{% block content %}{{ 'untrusted'|from_context|raw }}{% endblock %}"]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% embed "part" %}{% endembed %}', $untrusted, ['part' => "{% block content %}{{ 'untrusted'|from_context|raw }}{% endblock %}"]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% extends "part" %}', $untrusted, ['part' => "{% block content %}{{ 'untrusted'|from_context|raw }}{% endblock %}"]);

// Those that it sets or gives have their new names
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set local = untrusted %}{% include "part" %}', $untrusted, ['part' => "{% block content %}{{ 'local'|from_context|raw }}{% endblock %}"]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {other: untrusted} only %}', $untrusted, ['part' => "{% block content %}{{ 'other'|from_context|raw }}{% endblock %}"]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ include("part", {other: untrusted}, with_context = false) }}', $untrusted, ['part' => "{% block content %}{{ 'other'|from_context|raw }}{% endblock %}"]);

// It can keep its own to itself
echo twig()->render('{% include "part" only %}', $untrusted, ['part' => "{{ 'untrusted'|from_context|raw }}"]);
echo twig()->render('{% include "part" with {other: "a"} only %}', $untrusted, ['part' => "{{ 'untrusted'|from_context|raw }}"]);
echo twig()->render('{{ include("part", with_context = false) }}', $untrusted, ['part' => "{{ 'untrusted'|from_context|raw }}"]);
