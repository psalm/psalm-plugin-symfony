<?php // A variable safe to print still gives the tainted values it holds

namespace WhatVariableHoldsIsTainted;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
$printed = htmlspecialchars($url, ENT_QUOTES);

// Its attribute, printed directly, through another variable and in a macro
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{{ value.url|raw }}', ['url' => $url], $printed);
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{% set copy = value %}{{ copy.url|raw }}', ['url' => $url], $printed);
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{% macro show(shown) %}{{ shown.url|raw }}{% endmacro %}{{ _self.show(value) }}', ['url' => $url], $printed);

// In an included template, which gets the variables or is given them
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{% include "part" %}', ['url' => $url], $printed, ['part' => '{{ value.url|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{% include "part" with {copy: value} %}', ['url' => $url], $printed, ['part' => '{{ copy.url|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{% include "part" with {value: value} only %}', ['url' => $url], $printed, ['part' => '{{ value.url|raw }}']);

// In a loop
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{% for item in value %}{{ item|raw }}{% endfor %}', ['url' => $url], $printed);
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{% set copy = value %}{% for item in copy %}{{ item|raw }}{% endfor %}', ['url' => $url], $printed);
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{% include "part" %}', ['url' => $url], $printed, ['part' => '{% for item in value %}{{ item|raw }}{% endfor %}']);

// The result of a filter can hold anything of its input
// error: TaintedHtml, TaintedTextWithQuotes
render_view('{{ value|upper|raw }}', ['url' => $url], $printed);
