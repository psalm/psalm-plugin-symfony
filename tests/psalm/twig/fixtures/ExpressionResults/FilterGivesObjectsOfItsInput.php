<?php // What a filter or a function of Twig returns has the properties of the objects that it is given, not those of others

namespace ExpressionResults\FilterGivesObjectsOfItsInput;

// The name of a user is tainted, that of a group is not
final class User
{
    public string $name = '';
    public string $id = '';
}

final class Group
{
    public string $name = '';
    public ?User $owner = null;
}

$user = new User();
$user->name = untrusted();
$group = new Group();
$group->owner = $user;
$variables = ['user' => $user, 'users' => [$user], 'group' => $group, 'groups' => [$group], 'words' => ['literal'], 'missing' => null];

// One item. The last template is safe because Twig escapes what it prints without the raw filter
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (users|first).name|raw }}', $variables);
echo twig()->render('{{ (users|first).id|raw }}', $variables);
echo twig()->render('{{ (users|first).name }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set item = users|last %}{{ item.name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ max(users).name|raw }}', $variables);
echo twig()->render('{{ max(groups).name|raw }}', $variables);
echo twig()->render('{{ (groups|find(g => g.name)).name|raw }}', $variables);

// Some of the items, or all of them in another order
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (users|reverse)[0].name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for item in users|slice(0, 1) %}{{ item.name|raw }}{% endfor %}', $variables);
echo twig()->render('{{ (groups|slice(0, 1))[0].name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for item in users|sort %}{{ item.name|raw }}{% endfor %}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for item in users|merge([]) %}{{ item.name|raw }}{% endfor %}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (users|filter(u => u.id))[0].name|raw }}', $variables);
echo twig()->render('{{ (groups|filter(g => g.name))[0].name|raw }}', $variables);

// The items in batches, the last one filled up with the second argument
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for row in users|batch(2) %}{% for item in row %}{{ item.name|raw }}{% endfor %}{% endfor %}', $variables);
echo twig()->render('{% for row in groups|batch(2, group) %}{% for item in row %}{{ item.name|raw }}{% endfor %}{% endfor %}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for row in [1]|batch(2, user) %}{{ row[1].name|raw }}{% endfor %}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (words|batch(fill: user, size: 2)|first|last).name|raw }}', $variables);

// What an arrow function returns, or a property of the items
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (groups|map(g => g.owner))[0].name|raw }}', $variables);
echo twig()->render('{{ (groups|map(g => g))[0].name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (groups|map(g => {o: g.owner}))[0].o.name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ groups|map(g => g.owner.name)|first|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (groups|column("owner"))[0].name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (groups|reduce((carry, g) => g.owner, missing)).name|raw }}', $variables);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (groups|reduce((carry, g) => carry, user)).name|raw }}', $variables);
echo twig()->render('{{ (groups|reduce((carry, g) => g, group)).name|raw }}', $variables);

// Any argument of a filter can be in its result
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (users|slice(0, user.name))|join|raw }}', $variables);
