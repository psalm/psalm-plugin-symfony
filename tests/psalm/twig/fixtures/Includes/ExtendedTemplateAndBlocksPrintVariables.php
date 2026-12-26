<?php // A template also prints what the template it extends prints, and what the blocks it overrides print

namespace Includes\ExtendedTemplateAndBlocksPrintVariables;

// In a block of the extending template
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% extends "base" %}{% block body %}{{ untrusted|raw }}{% endblock %}', ['untrusted' => untrusted()], ['base' => 'Base {% block body %}{% endblock %}']);

// In the extended template
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% extends "base" %}{% block content %}{% endblock %}', ['untrusted' => untrusted()], ['base' => '<title>{{ untrusted|raw }}</title>{% block content %}{% endblock %}']);

// In a block that an embed overrides
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% embed "part" %}{% block content %}{{ untrusted|raw }}{% endblock %}{% endembed %}', ['untrusted' => untrusted()], ['part' => '{% block content %}{% endblock %}']);
