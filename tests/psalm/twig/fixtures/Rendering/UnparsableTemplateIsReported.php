<?php // A template that Twig cannot parse is reported, because its taints are unknown

namespace Rendering\UnparsableTemplateIsReported;

// error: UnanalyzedTwigTemplate "The taints of the Twig template are not analyzed: Unknown "some_unknown_filter" filter."
echo twig()->render('{{ untrusted|some_unknown_filter }}', ['untrusted' => untrusted()]);
// error: UnanalyzedTwigTemplate "The taints of the Twig template are not analyzed: Unknown "some_unknown_function" function."
echo twig()->render('{{ some_unknown_function() }}', ['untrusted' => untrusted()]);
// error: UnanalyzedTwigTemplate "The taints of the Twig template are not analyzed: Unknown "some_unknown_tag" tag."
echo twig()->render('{% some_unknown_tag %}', ['untrusted' => untrusted()]);

// The analysis goes on with the other templates
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|raw }}', ['untrusted' => untrusted()]);
echo twig()->render('{{ untrusted }}', ['untrusted' => untrusted()]);
