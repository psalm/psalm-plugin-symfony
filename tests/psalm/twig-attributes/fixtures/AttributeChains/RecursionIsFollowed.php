<?php // A macro or a template that calls itself displays the attributes of what each of its calls is given

namespace AttributeChains\RecursionIsFollowed;

final class User { public string $name = ''; }
final class Title { public string $name = ''; }

$user = new User();
$user->name = untrusted();

// An object of the same class each time
final class Node { public User $user; public Title $title; public ?Node $next = null; }
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro tree(node) %}{{ node.user.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => new Node()]);
echo twig()->render('{% macro tree(node) %}{{ node.title.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => new Node()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "tree" with {node: value} only %}', ['value' => new Node()], ['tree' => '{{ node.user.name|raw }}{% include "tree" with {node: node.next} only %}']);
echo twig()->render('{% include "tree" with {node: value} only %}', ['value' => new Node()], ['tree' => '{{ node.title.name|raw }}{% include "tree" with {node: node.next} only %}']);

// From the 9th call on (TemplateEvaluator::MAX_RECURSION is 8), the calls are only given the classes of the objects, so
// that a macro whose argument grows comes to an end. Classes are enough to find the attributes of the 12th one here
final class Level1 { public ?Level2 $next = null; }
final class Level2 { public ?Level3 $next = null; }
final class Level3 { public ?Level4 $next = null; }
final class Level4 { public ?Level5 $next = null; }
final class Level5 { public ?Level6 $next = null; }
final class Level6 { public ?Level7 $next = null; }
final class Level7 { public ?Level8 $next = null; }
final class Level8 { public ?Level9 $next = null; }
final class Level9 { public ?Level10 $next = null; }
final class Level10 { public ?Level11 $next = null; }
final class Level11 { public ?Level12 $next = null; }
final class Level12 { public ?User $user = null; public ?Title $title = null; }
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro tree(node) %}{{ node.user.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => new Level1()]);
echo twig()->render('{% macro tree(node) %}{{ node.title.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => new Level1()]);

// Arrays are only given to the first 8 calls: the 7th call reads the item after 6 `next`, the 8th one that after 7
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro tree(node) %}{{ node.item.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => $user]]]]]]]]);
echo twig()->render('{% macro tree(node) %}{{ node.item.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => new Title()]]]]]]]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro tree(node) %}{{ node.item.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => $user]]]]]]]]]);
echo twig()->render('{% macro tree(node) %}{{ node.item.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => new Title()]]]]]]]]]);
// After 8 and 11 `next` the item is of no known class, and not of any other one
echo twig()->render('{% macro tree(node) %}{{ node.item.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => new Title()]]]]]]]]]]);
echo twig()->render('{% macro tree(node) %}{{ node.item.name|raw }}{{ _self.tree(node.next) }}{% endmacro %}{{ _self.tree(value) }}', ['value' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['next' => ['item' => new Title()]]]]]]]]]]]]]);

// The analysis of a macro that puts what it is given into one more array each time ends
echo twig()->render('{% macro wrap() %}{{ varargs[0][0][0][0][0][0][0][0][0][0][0][0].name|raw }}{{ _self.wrap(varargs) }}{% endmacro %}{{ _self.wrap(title) }}', ['title' => new Title()]);
