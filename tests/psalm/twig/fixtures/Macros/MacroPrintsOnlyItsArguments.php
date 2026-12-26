<?php // A macro prints the arguments of its call, and does not see the variables of the template

namespace Macros\MacroPrintsOnlyItsArguments;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro bold(value) %}<b>{{ value|raw }}</b>{% endmacro %}{{ _self.bold(untrusted) }}', ['untrusted' => untrusted()]);
echo twig()->render('{% macro bold(value) %}<b>{{ value }}</b>{% endmacro %}{{ _self.bold(untrusted) }}', ['untrusted' => untrusted()]);
echo twig()->render('{% macro show() %}<b>{{ untrusted|raw }}</b>{% endmacro %}{{ _self.show() }}', ['untrusted' => untrusted()]);
echo twig()->render("{% macro bold(untrusted) %}<b>{{ untrusted|raw }}</b>{% endmacro %}{{ _self.bold('safe') }} {{ untrusted }}", ['untrusted' => untrusted()]);

// Each argument goes into its own parameter, also by name
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render(<<<'TWIG'
    {% macro link(label, url) %}<a href="{{ url }}">{{ label|raw }}</a>{% endmacro %}
    {{ _self.link(url: '/', label: untrusted) }}
    TWIG, ['untrusted' => untrusted()]);
// error: TaintedUrlScheme
echo twig()->render('{% macro link(label, url) %}<a href="{{ url }}">{{ label|raw }}</a>{% endmacro %}{{ _self.link("<i>home</i>", untrusted) }}', ['untrusted' => untrusted()]);

// `varargs` has the arguments without a parameter
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render("{% macro all() %}{{ varargs|join(', ')|raw }}{% endmacro %}{{ _self.all('safe', untrusted) }}", ['untrusted' => untrusted()]);
