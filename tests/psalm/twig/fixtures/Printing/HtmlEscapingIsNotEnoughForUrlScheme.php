<?php // A value escaped for HTML is still tainted where it can give the scheme of a URL, which can be `javascript:`

namespace Printing\HtmlEscapingIsNotEnoughForUrlScheme;

$variables = ['untrusted' => untrusted(), 'other' => 'a'];

// error: TaintedUrlScheme
echo twig()->render('<a href="{{ untrusted }}">x</a>', $variables);
// error: TaintedUrlScheme
echo twig()->render("<a href=' {{ untrusted }}'>x</a>", $variables);
// error: TaintedUrlScheme
echo twig()->render('<form action="{{ untrusted }}"></form>', $variables);
// error: TaintedUrlScheme
echo twig()->render('<button formaction="{{ untrusted }}">x</button>', $variables);
// error: TaintedUrlScheme
echo twig()->render('<iframe src="{{ untrusted }}"></iframe>', $variables);
// error: TaintedUrlScheme
echo twig()->render('<a href="{{ untrusted|e(\'html_attr\') }}">x</a>', $variables);
// This strategy encodes the colon
echo twig()->render('<a href="{{ untrusted|e(\'url\') }}">x</a>', $variables);
// The browser does not run code for the URL of an image
echo twig()->render('<img src="{{ untrusted }}">', $variables);

// The text in front does not end the scheme
// error: TaintedUrlScheme
echo twig()->render('<a href="java{{ untrusted }}">x</a>', $variables);
// error: TaintedUrlScheme
echo twig()->render('<a href="&{{ untrusted }}">x</a>', $variables);
// error: TaintedUrlScheme
echo twig()->render('<a href="{% if other %}/path/{% endif %}{{ untrusted }}">x</a>', $variables);

// The scheme in front runs code
// error: TaintedUrlScheme
echo twig()->render('<a href="javascript:{{ untrusted }}">x</a>', $variables);
// error: TaintedUrlScheme
echo twig()->render('<a href="data:text/html,{{ untrusted }}">x</a>', $variables);
// error: TaintedUrlScheme
echo twig()->render('<a href="{{ other }}javascript:{{ untrusted }}">x</a>', $variables);
// error: TaintedUrlScheme
echo twig()->render('<a href="{% if other %}javascript:{% else %}/{% endif %}{{ untrusted }}">x</a>', $variables);

// The text in front makes any other scheme impossible
echo twig()->render('<a href="/path/{{ untrusted }}">x</a>', $variables);
echo twig()->render('<a href="https://example.com/{{ untrusted }}">x</a>', $variables);
echo twig()->render('<a href="?q={{ untrusted }}">x</a>', $variables);
echo twig()->render('<a href="&/{{ untrusted }}">x</a>', $variables);
echo twig()->render('<a href="{% if other %}/path/{% else %}?q={% endif %}{{ untrusted }}">x</a>', $variables);
