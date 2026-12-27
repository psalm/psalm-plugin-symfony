<?php // A value escaped for HTML is still tainted where it is part of code, such as in a script or an event handler

namespace Printing\HtmlEscapingIsNotEnoughInCode;

$untrusted = ['untrusted' => untrusted()];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<script>var x = {{ untrusted }};</script>', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<script type="module">go(\'{{ untrusted }}\');</script>', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<script>{% if untrusted %}{{ untrusted }}{% endif %}</script>', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<script>{% block code %}var x = {{ untrusted }};{% endblock %}</script>', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("<script>{{ untrusted|e('html_attr') }}</script>", $untrusted);
echo twig()->render("<script>var x = '{{ untrusted|e('js') }}';</script>", $untrusted);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<a onclick="go(\'{{ untrusted }}\')">x</a>', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<a href="/" ONCLICK=\'go("{{ untrusted }}")\'>x</a>', $untrusted);
echo twig()->render('<a onclick="go(\'{{ untrusted|e(\'js\') }}\')">x</a>', $untrusted);

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<style>p { color: {{ untrusted }}; }</style>', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<div style="color: {{ untrusted }}"></div>', $untrusted);
echo twig()->render('<div style="color: {{ untrusted|e(\'css\') }}"></div>', $untrusted);

// The document of a frame can reach the page, unless a sandbox gives it another origin
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<iframe srcdoc="{{ untrusted }}"></iframe>', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<iframe sandbox="allow-scripts allow-same-origin" srcdoc="{{ untrusted }}"></iframe>', $untrusted);
echo twig()->render('<iframe sandbox="allow-scripts" srcdoc="{{ untrusted }}"></iframe>', $untrusted);
// The analysis only knows the attributes in front of the value
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('<iframe srcdoc="{{ untrusted }}" sandbox="allow-scripts"></iframe>', $untrusted);

// These places are not code
echo twig()->render('<p>{{ untrusted }}</p>', $untrusted);
echo twig()->render('<div title="{{ untrusted }}"></div>', $untrusted);
echo twig()->render('<script></script><p>{{ untrusted }}</p>', $untrusted);
echo twig()->render('<!-- <script> --><p>{{ untrusted }}</p>', $untrusted);
