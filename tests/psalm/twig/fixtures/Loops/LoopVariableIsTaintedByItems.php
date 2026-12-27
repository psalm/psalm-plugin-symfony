<?php // Inside a loop, its variables are tainted by the items and the keys of what it goes over

namespace Loops\LoopVariableIsTaintedByItems;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for item in items %}<li>{{ item|raw }}</li>{% endfor %}', ['items' => ['literal' => untrusted()]]);
echo twig()->render('{% for key, item in items %}<li>{{ key|raw }}</li>{% endfor %}', ['items' => ['literal' => untrusted()]]);

// After the loop, the variable has its value from before the loop again
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for item in items %}{% endfor %}{{ item|raw }}', ['items' => ['literal'], 'item' => untrusted()]);
echo twig()->render('{% for item in items %}{% endfor %}{{ item|raw }}', ['items' => [untrusted()], 'item' => 'literal']);
