<?php // A variable that holds a tainted value, but gives an escaped one when printed, is safe to print

namespace VariableIsPrintedSafely;

$url = \is_string($_GET['url']) ? $_GET['url'] : '';
$printed = htmlspecialchars($url, ENT_QUOTES);

// Directly, through another variable and in a macro
render_view('{{ value|raw }}', ['url' => $url], $printed);
render_view('{% set copy = value %}{{ copy|raw }}', ['url' => $url], $printed);
render_view("{% set copy = '' %}{% if value %}{% set copy = value %}{% endif %}{{ copy|raw }}", ['url' => $url], $printed);
render_view('{% macro show(shown) %}{{ shown|raw }}{% endmacro %}{{ _self.show(value) }}', ['url' => $url], $printed);

// In an included template, which gets the variables or is given them
render_view('{% include "part" %}', ['url' => $url], $printed, ['part' => '{{ value|raw }}']);
render_view('{% set copy = value %}{% include "part" %}', ['url' => $url], $printed, ['part' => '{{ copy|raw }}']);
render_view('{% include "part" with {copy: value} %}', ['url' => $url], $printed, ['part' => '{{ copy|raw }}']);
render_view('{% include "part" with {value: value} only %}', ['url' => $url], $printed, ['part' => '{{ value|raw }}']);
