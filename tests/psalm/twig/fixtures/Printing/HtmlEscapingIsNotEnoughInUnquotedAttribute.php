<?php // A value escaped for HTML is still tainted in an attribute without quotes, which a space ends

namespace Printing\HtmlEscapingIsNotEnoughInUnquotedAttribute;

// error: TaintedHtmlAttribute
echo twig()->render('<div title={{ untrusted }}></div>', ['untrusted' => untrusted()]);
// error: TaintedHtmlAttribute
echo twig()->render('<img alt=x{{ untrusted }}>', ['untrusted' => untrusted()]);
echo twig()->render('<div title="{{ untrusted }}"></div>', ['untrusted' => untrusted()]);
// This strategy encodes the space
echo twig()->render("<div title={{ untrusted|e('html_attr') }}></div>", ['untrusted' => untrusted()]);

// The value can also give the scheme of the URL
// error: TaintedHtmlAttribute, TaintedUrlScheme
echo twig()->render('<a href={{ untrusted }}>x</a>', ['untrusted' => untrusted()]);
