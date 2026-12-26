<?php // A loop gives the objects that an array has under any of its keys

namespace ArrayKeys\LoopGivesItemsOfArray;

final class User { public string $name = ''; public string $id = ''; }
final class Title { public string $name = ''; }

$user = new User();
$user->name = untrusted();

// The items are the objects, of a list under a key
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for item in data.users %}<p>{{ item.name|raw }}</p>{% endfor %}', ['data' => ['users' => [$user]]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for item in data["users"] %}<p>{{ item.name|raw }}</p>{% endfor %}', ['data' => ['users' => [$user]]]);

// The items are arrays with the object
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for row in rows %}<p>{{ row.admin.name|raw }}</p>{% endfor %}', ['rows' => [['admin' => $user]]]);

// The items of the items are such arrays
$rows = [[['item' => $user, 'title' => new Title()]]];
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for row in rows %}{% for cell in row %}{{ cell.item.name|raw }}{% endfor %}{% endfor %}', ['rows' => $rows]);
echo twig()->render('{% for row in rows %}{% for cell in row %}{{ cell.item.id|raw }}{% endfor %}{% endfor %}', ['rows' => $rows]);
echo twig()->render('{% for row in rows %}{% for cell in row %}{{ cell.title.name|raw }}{% endfor %}{% endfor %}', ['rows' => $rows]);
